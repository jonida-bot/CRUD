<?php
/**
 * JSON API for students.
 *
 *   GET    api.php                 list (supports ?q= &status= &class= &sort= &dir= &page= &per_page=)
 *   GET    api.php?id=1            single student
 *   POST   api.php                 create   (requires X-API-Key)
 *   PUT    api.php?id=1            replace  (requires X-API-Key)
 *   PATCH  api.php?id=1            partial  (requires X-API-Key)
 *   DELETE api.php?id=1            remove   (requires X-API-Key)
 */
declare(strict_types=1);

require_once __DIR__ . '/src/config.php';
require_once __DIR__ . '/connect-db.php';
require_once __DIR__ . '/src/students.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// ---------------------------------------------------------------
// CORS: only configured origins are allowed, never "*".
// ---------------------------------------------------------------
$allowedOrigins = array_filter(array_map('trim', explode(',', config('APP_ORIGIN'))));
$origin         = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-API-Key');
    header('Access-Control-Max-Age: 600');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ---------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------

function respond(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

/** Read and decode the request body. */
function get_body(): array
{
    $raw  = file_get_contents('php://input') ?: '';
    $type = $_SERVER['CONTENT_TYPE'] ?? '';

    if (str_contains($type, 'application/json')) {
        if (trim($raw) === '') {
            respond(['success' => false, 'message' => 'Trupi i kerkeses eshte bosh.'], 400);
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            respond(['success' => false, 'message' => 'JSON i pavlefshem.'], 400);
        }
        return $data;
    }

    parse_str($raw, $data);
    return is_array($data) ? $data : [];
}

/** Constant-time API key check, required for every write. */
function require_api_key(): void
{
    $expected = config('API_KEY');
    $provided = $_SERVER['HTTP_X_API_KEY'] ?? '';

    if ($expected === '') {
        error_log('API_KEY is not configured; refusing write request.');
        respond(['success' => false, 'message' => 'API-ja nuk eshte konfiguruar per shkrim.'], 503);
    }
    if (!is_string($provided) || !hash_equals($expected, $provided)) {
        respond(['success' => false, 'message' => 'API key mungon ose eshte i pavlefshem.'], 401);
    }
}

/**
 * Validate student input for the API. Mirrors the web rules.
 * $base supplies existing values so PATCH can send only some fields.
 */
function validate_api_student(array $body, ?int $ignoreId = null, array $base = []): array
{
    global $conn;
    $errors = [];

    $firstname = trim((string)($body['firstname'] ?? $base['firstname'] ?? ''));
    $lastname  = trim((string)($body['lastname']  ?? $base['lastname']  ?? ''));
    $ageRaw    = trim((string)($body['age']       ?? $base['age']       ?? ''));
    $email     = trim((string)($body['email']     ?? $base['email']     ?? ''));
    $class     = trim((string)($body['class']     ?? $base['class']     ?? ''));
    $status    = trim((string)($body['status']    ?? $base['status']    ?? 'active'));

    if ($firstname === '' || mb_strlen($firstname) > 100) {
        $errors['firstname'] = 'firstname kerkohet dhe duhet te jete deri 100 karaktere.';
    }
    if ($lastname === '' || mb_strlen($lastname) > 100) {
        $errors['lastname'] = 'lastname kerkohet dhe duhet te jete deri 100 karaktere.';
    }
    if (!preg_match('/^\d{1,3}$/', $ageRaw) || (int)$ageRaw < MIN_AGE || (int)$ageRaw > MAX_AGE) {
        $errors['age'] = 'age duhet te jete numer i plote ndermjet ' . MIN_AGE . ' dhe ' . MAX_AGE . '.';
    }
    if ($email !== '') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $errors['email'] = 'email nuk eshte i vlefshem.';
        } else {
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
                $errors['email'] = 'email perdoret nga nje student tjeter.';
            }
        }
    }
    if ($class !== '' && mb_strlen($class) > 50) {
        $errors['class'] = 'class nuk mund te kaloje 50 karaktere.';
    }
    if (!in_array($status, STUDENT_STATUSES, true)) {
        $errors['status'] = 'status duhet te jete: ' . implode(', ', STUDENT_STATUSES) . '.';
    }

    if ($errors) {
        respond(['success' => false, 'message' => 'Validimi deshtoi.', 'errors' => $errors], 422);
    }

    return [
        'firstname' => $firstname,
        'lastname'  => $lastname,
        'age'       => (int)$ageRaw,
        'email'     => $email === '' ? null : $email,
        'class'     => $class === '' ? null : $class,
        'status'    => $status,
    ];
}

// ---------------------------------------------------------------
// Routing
// ---------------------------------------------------------------

$method = $_SERVER['REQUEST_METHOD'];
$idRaw  = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$id     = ($idRaw !== false && $idRaw !== null && $idRaw > 0) ? $idRaw : null;

try {
    if ($method === 'GET') {
        if ($id !== null) {
            $student = find_student($conn, $id);
            $student
                ? respond(['success' => true, 'data' => $student])
                : respond(['success' => false, 'message' => 'Studenti nuk u gjet.'], 404);
        }

        $search = trim((string)($_GET['q']      ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $class  = trim((string)($_GET['class']  ?? ''));
        $sort   = (string)($_GET['sort'] ?? 'id');
        $dir    = (string)($_GET['dir']  ?? 'ASC');

        $perPage = filter_input(INPUT_GET, 'per_page', FILTER_VALIDATE_INT) ?: 20;
        $perPage = max(1, min(100, $perPage));       // cap the page size
        $page    = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
        $page    = max(1, $page);

        $total      = count_students($conn, $search, $status, $class);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * $perPage;

        $rows = list_students($conn, $search, $status, $class, $sort, $dir, $perPage, $offset);

        respond([
            'success' => true,
            'count'   => count($rows),
            'data'    => $rows,
            'meta'    => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $totalPages,
            ],
        ]);
    }

    // Everything below changes data and needs a key.
    require_api_key();

    if ($method === 'POST') {
        $data  = validate_api_student(get_body());
        $newId = create_student($conn, $data);
        respond(['success' => true, 'data' => find_student($conn, $newId)], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        if ($id === null) {
            respond(['success' => false, 'message' => $method . ' kerkon ?id=.'], 400);
        }
        $existing = find_student($conn, $id);
        if ($existing === null) {
            respond(['success' => false, 'message' => 'Studenti nuk u gjet.'], 404);
        }
        // PATCH keeps existing values for fields that were not sent.
        $base = $method === 'PATCH' ? $existing : [];
        $data = validate_api_student(get_body(), $id, $base);
        update_student($conn, $id, $data);
        respond(['success' => true, 'data' => find_student($conn, $id)]);
    }

    if ($method === 'DELETE') {
        if ($id === null) {
            respond(['success' => false, 'message' => 'DELETE kerkon ?id=.'], 400);
        }
        delete_student($conn, $id)
            ? respond(['success' => true, 'message' => 'Studenti u fshi.'])
            : respond(['success' => false, 'message' => 'Studenti nuk u gjet.'], 404);
    }

    header('Allow: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    respond(['success' => false, 'message' => 'Metoda nuk mbeshtetet.'], 405);

} catch (mysqli_sql_exception $e) {
    // Never leak SQL details to the client.
    error_log('API database error: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Gabim i brendshem i serverit.'], 500);
}
