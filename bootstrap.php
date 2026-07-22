<?php
/**
 * Shared bootstrap: session, security helpers, validation, flash messages.
 * Every web page includes this file first.
 */
declare(strict_types=1);

require_once __DIR__ . '/src/config.php';
require_once __DIR__ . '/connect-db.php';

// ---------------------------------------------------------------
// Session
// ---------------------------------------------------------------
const SESSION_IDLE_TIMEOUT = 1800; // 30 minutes of inactivity

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_name('SHKOLLASESSID');
    session_start();
}

// Expire idle sessions.
if (!empty($_SESSION['user_id'])) {
    if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT) {
        destroy_session();
        set_flash('Sesioni skadoi. Ju lutem hyni perseri.', 'danger');
        redirect('login.php');
    }
    $_SESSION['last_activity'] = time();
}

// Basic hardening headers for every HTML page.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

// ---------------------------------------------------------------
// Output / navigation helpers
// ---------------------------------------------------------------

/** Escape a value for safe HTML output. */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

/** Render a friendly error page and stop, with a correct status code. */
function fail_page(int $status, string $message): never
{
    http_response_code($status);
    $safe = e($message);
    echo <<<HTML
<!DOCTYPE html>
<html lang="sq"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gabim {$status}</title><link rel="stylesheet" href="style.css"></head>
<body><div class="container"><div class="card"><div class="card-body">
<h1 class="page-title">Gabim {$status}</h1>
<div class="alert alert-danger">{$safe}</div>
<a href="view.php" class="btn btn-outline">Kthehu te lista</a>
</div></div></div></body></html>
HTML;
    exit;
}

// ---------------------------------------------------------------
// Authentication and roles
// ---------------------------------------------------------------

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'       => (int)$_SESSION['user_id'],
        'username' => (string)($_SESSION['username'] ?? ''),
        'role'     => (string)($_SESSION['role'] ?? 'user'),
    ];
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('Ju duhet te hyni per te vazhduar.', 'danger');
        redirect('login.php');
    }
}

/** Only administrators may pass. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        fail_page(403, 'Nuk keni leje per kete veprim. Kerkohet roli administrator.');
    }
}

/** Clear session data and its cookie completely. */
function destroy_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();          // fresh session so flash messages still work
    session_regenerate_id(true);
}

// ---------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || $submitted === '' || !hash_equals(csrf_token(), $submitted)) {
        fail_page(403, 'Kerkesa u refuzua: token CSRF i pavlefshem. Provoni perseri.');
    }
}

// ---------------------------------------------------------------
// Validation
// ---------------------------------------------------------------

if (!defined('STUDENT_STATUSES')) {
    define('STUDENT_STATUSES', ['active', 'inactive', 'graduated']);
}
if (!defined('MIN_AGE')) { define('MIN_AGE', 5); }
if (!defined('MAX_AGE')) { define('MAX_AGE', 100); }

/**
 * Validate student input.
 * Returns [data|null, errors] where errors maps field name => message,
 * so each message can be shown next to its own field.
 */
function validate_student(array $input, ?int $ignoreId = null): array
{
    global $conn;
    $errors = [];

    $firstname = trim((string)($input['firstname'] ?? ''));
    $lastname  = trim((string)($input['lastname']  ?? ''));
    $ageRaw    = trim((string)($input['age']       ?? ''));
    $email     = trim((string)($input['email']     ?? ''));
    $class     = trim((string)($input['class']     ?? ''));
    $status    = trim((string)($input['status']    ?? 'active'));

    if ($firstname === '') {
        $errors['firstname'] = 'Emri eshte i detyrueshem.';
    } elseif (mb_strlen($firstname) > 100) {
        $errors['firstname'] = 'Emri nuk mund te kaloje 100 karaktere.';
    }

    if ($lastname === '') {
        $errors['lastname'] = 'Mbiemri eshte i detyrueshem.';
    } elseif (mb_strlen($lastname) > 100) {
        $errors['lastname'] = 'Mbiemri nuk mund te kaloje 100 karaktere.';
    }

    // Reject anything that is not a plain whole number (blocks "20.9", "1e3", "0x14").
    if ($ageRaw === '') {
        $errors['age'] = 'Mosha eshte e detyrueshme.';
    } elseif (!preg_match('/^\d{1,3}$/', $ageRaw)) {
        $errors['age'] = 'Mosha duhet te jete nje numer i plote.';
    } elseif ((int)$ageRaw < MIN_AGE || (int)$ageRaw > MAX_AGE) {
        $errors['age'] = 'Mosha duhet te jete ndermjet ' . MIN_AGE . ' dhe ' . MAX_AGE . '.';
    }

    if ($email !== '') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $errors['email'] = 'Email-i nuk eshte i vlefshem.';
        } else {
            // Email must stay unique across students.
            $sql  = 'SELECT id FROM players WHERE email = ?' . ($ignoreId !== null ? ' AND id <> ?' : '');
            $stmt = $conn->prepare($sql);
            if ($ignoreId !== null) {
                $stmt->bind_param('si', $email, $ignoreId);
            } else {
                $stmt->bind_param('s', $email);
            }
            $stmt->execute();
            $taken = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($taken) {
                $errors['email'] = 'Ky email perdoret nga nje student tjeter.';
            }
        }
    }

    if ($class !== '' && mb_strlen($class) > 50) {
        $errors['class'] = 'Klasa nuk mund te kaloje 50 karaktere.';
    }

    if (!in_array($status, STUDENT_STATUSES, true)) {
        $errors['status'] = 'Statusi nuk eshte i vlefshem.';
    }

    if ($errors) {
        return [null, $errors];
    }

    return [[
        'firstname' => $firstname,
        'lastname'  => $lastname,
        'age'       => (int)$ageRaw,
        'email'     => $email === '' ? null : $email,
        'class'     => $class === '' ? null : $class,
        'status'    => $status,
    ], []];
}

// ---------------------------------------------------------------
// Flash messages
// ---------------------------------------------------------------

function set_flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function pull_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

// ---------------------------------------------------------------
// Audit log
// ---------------------------------------------------------------

/** Record a state-changing action. Never interrupts the main request. */
function audit(string $action, ?int $entityId = null, string $details = '', string $entity = 'player'): void
{
    global $conn;
    $user = current_user();
    $userId   = $user['id']       ?? null;
    $username = $user['username'] ?? 'anonim';
    $ip       = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $details  = mb_substr($details, 0, 500);

    try {
        $stmt = $conn->prepare(
            'INSERT INTO audit_log (user_id, username, action, entity, entity_id, details, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('isssiss', $userId, $username, $action, $entity, $entityId, $details, $ip);
        $stmt->execute();
        $stmt->close();
    } catch (mysqli_sql_exception $e) {
        error_log('Audit log write failed: ' . $e->getMessage());
    }
}
