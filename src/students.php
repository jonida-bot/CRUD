<?php
/**
 * All student database access lives here, so pages stay free of SQL.
 * Every query with user input uses a prepared statement.
 */
declare(strict_types=1);

// These may already be defined by bootstrap.php; the API loads this file directly.
if (!defined('STUDENT_STATUSES')) {
    define('STUDENT_STATUSES', ['active', 'inactive', 'graduated']);
}
if (!defined('MIN_AGE')) { define('MIN_AGE', 5); }
if (!defined('MAX_AGE')) { define('MAX_AGE', 100); }

/** Columns the user is allowed to sort by (allow-list, never raw input). */
const SORTABLE_COLUMNS = [
    'id'        => 'id',
    'firstname' => 'firstname',
    'lastname'  => 'lastname',
    'age'       => 'age',
    'class'     => 'class',
    'status'    => 'status',
    'created_at' => 'created_at',
];

/**
 * Build the shared WHERE clause for search/filter.
 * Returns [sql, types, params] ready for bind_param.
 */
function student_filters(string $search, string $status, string $class): array
{
    $where  = [];
    $types  = '';
    $params = [];

    if ($search !== '') {
        $where[]  = '(firstname LIKE ? OR lastname LIKE ? OR email LIKE ?)';
        $like     = '%' . $search . '%';
        $types   .= 'sss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if ($status !== '' && in_array($status, STUDENT_STATUSES, true)) {
        $where[]  = 'status = ?';
        $types   .= 's';
        $params[] = $status;
    }
    if ($class !== '') {
        $where[]  = 'class = ?';
        $types   .= 's';
        $params[] = $class;
    }

    $sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    return [$sql, $types, $params];
}

/** Count students matching the filters. */
function count_students(mysqli $conn, string $search = '', string $status = '', string $class = ''): int
{
    [$whereSql, $types, $params] = student_filters($search, $status, $class);
    $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM players' . $whereSql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $total = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
    return $total;
}

/** Fetch one page of students. */
function list_students(
    mysqli $conn,
    string $search = '',
    string $status = '',
    string $class = '',
    string $sort = 'id',
    string $dir = 'DESC',
    int $limit = 10,
    int $offset = 0
): array {
    // Sort column and direction come from allow-lists, so they are safe to inline.
    $column = SORTABLE_COLUMNS[$sort] ?? 'id';
    $dir    = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';

    [$whereSql, $types, $params] = student_filters($search, $status, $class);

    $sql = 'SELECT id, firstname, lastname, age, email, class, status, created_at, updated_at
            FROM players' . $whereSql . " ORDER BY {$column} {$dir}, id DESC LIMIT ? OFFSET ?";

    $stmt     = $conn->prepare($sql);
    $types   .= 'ii';
    $params[] = $limit;
    $params[] = $offset;
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return array_map('normalize_student', $rows);
}

/** Fetch a single student, or null. */
function find_student(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare(
        'SELECT id, firstname, lastname, age, email, class, status, created_at, updated_at
         FROM players WHERE id = ?'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? normalize_student($row) : null;
}

/** Insert a student and return the new id. */
function create_student(mysqli $conn, array $data): int
{
    $stmt = $conn->prepare(
        'INSERT INTO players (firstname, lastname, age, email, class, status)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'ssisss',
        $data['firstname'], $data['lastname'], $data['age'],
        $data['email'], $data['class'], $data['status']
    );
    $stmt->execute();
    $id = (int)$conn->insert_id;
    $stmt->close();
    return $id;
}

/** Update a student. Returns false when the row does not exist. */
function update_student(mysqli $conn, int $id, array $data): bool
{
    if (find_student($conn, $id) === null) {
        return false;
    }
    $stmt = $conn->prepare(
        'UPDATE players SET firstname = ?, lastname = ?, age = ?, email = ?, class = ?, status = ?
         WHERE id = ?'
    );
    $stmt->bind_param(
        'ssisssi',
        $data['firstname'], $data['lastname'], $data['age'],
        $data['email'], $data['class'], $data['status'], $id
    );
    $stmt->execute();
    $stmt->close();
    return true;
}

/** Delete a student. Returns false when nothing was deleted. */
function delete_student(mysqli $conn, int $id): bool
{
    $stmt = $conn->prepare('DELETE FROM players WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();
    return $deleted === 1;
}

/** Distinct class names, for the filter dropdown. */
function list_classes(mysqli $conn): array
{
    $result = $conn->query("SELECT DISTINCT class FROM players WHERE class IS NOT NULL AND class <> '' ORDER BY class ASC");
    return array_column($result->fetch_all(MYSQLI_ASSOC), 'class');
}

/** Dashboard counters. */
function student_stats(mysqli $conn): array
{
    $row = $conn->query(
        "SELECT
            COUNT(*) AS total,
            SUM(status = 'active')    AS active,
            SUM(status = 'inactive')  AS inactive,
            SUM(status = 'graduated') AS graduated,
            ROUND(AVG(age), 1)        AS avg_age,
            SUM(created_at >= (NOW() - INTERVAL 7 DAY)) AS recent
         FROM players"
    )->fetch_assoc();

    return [
        'total'     => (int)$row['total'],
        'active'    => (int)$row['active'],
        'inactive'  => (int)$row['inactive'],
        'graduated' => (int)$row['graduated'],
        'avg_age'   => $row['avg_age'] !== null ? (float)$row['avg_age'] : 0.0,
        'recent'    => (int)$row['recent'],
    ];
}

/**
 * MySQLi returns every column as a string. Cast numbers back to real
 * numbers so the API emits correct JSON types.
 */
function normalize_student(array $row): array
{
    $row['id']  = (int)$row['id'];
    $row['age'] = (int)$row['age'];
    return $row;
}
