<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'connect-db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;
function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
}

function getBody() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if ($data === null) {
        parse_str($raw, $data);
    }
    return $data ?? [];
}

if ($method === 'GET') {

    if ($id !== null) {
        $stmt = $conn->prepare("SELECT * FROM players WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            respond(['success' => true, 'data' => $row]);
        } else {
            respond(['success' => false, 'message' => 'Studenti nuk u gjet.'], 404);
        }

    } else {
        $result = $conn->query("SELECT * FROM players ORDER BY id ASC");
        $rows   = $result->fetch_all(MYSQLI_ASSOC);
        respond(['success' => true, 'count' => count($rows), 'data' => $rows]);
    }
}

if ($method === 'POST') {

    $body = getBody();

    $firstname = trim($body['firstname'] ?? '');
    $lastname  = trim($body['lastname']  ?? '');
    $age       = isset($body['age']) ? (int)$body['age'] : 0;

    if ($firstname === '' || $lastname === '' || $age <= 0) {
        respond(['success' => false, 'message' => 'Fushat firstname, lastname dhe age jane te detyruara.'], 400);
    }

    $stmt = $conn->prepare("INSERT INTO players (firstname, lastname, age) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $firstname, $lastname, $age);

    if ($stmt->execute()) {
        $newId = $conn->insert_id;
        $stmt->close();
        respond([
            'success' => true,
            'message' => 'Studenti u shtua me sukses.',
            'data'    => ['id' => $newId, 'firstname' => $firstname, 'lastname' => $lastname, 'age' => $age]
        ], 201);
    } else {
        respond(['success' => false, 'message' => 'Gabim ne databaze: ' . $conn->error], 500);
    }
}

if ($method === 'PUT') {

    if ($id === null) {
        respond(['success' => false, 'message' => 'Kerkesa PUT kerkon parametrin ?id='], 400);
    }

    $body = getBody();

    $firstname = trim($body['firstname'] ?? '');
    $lastname  = trim($body['lastname']  ?? '');
    $age       = isset($body['age']) ? (int)$body['age'] : 0;

    if ($firstname === '' || $lastname === '' || $age <= 0) {
        respond(['success' => false, 'message' => 'Fushat firstname, lastname dhe age jane te detyruara.'], 400);
    }

    $stmt = $conn->prepare("UPDATE players SET firstname=?, lastname=?, age=? WHERE id=?");
    $stmt->bind_param("ssii", $firstname, $lastname, $age, $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows === 0) {
            respond(['success' => false, 'message' => 'Studenti nuk u gjet ose te dhenat jane te njejta.'], 404);
        }
        $stmt->close();
        respond([
            'success' => true,
            'message' => 'Studenti u perditesua me sukses.',
            'data'    => ['id' => $id, 'firstname' => $firstname, 'lastname' => $lastname, 'age' => $age]
        ]);
    } else {
        respond(['success' => false, 'message' => 'Gabim ne databaze: ' . $conn->error], 500);
    }
}

if ($method === 'DELETE') {

    if ($id === null) {
        respond(['success' => false, 'message' => 'Kerkesa DELETE kerkon parametrin ?id='], 400);
    }

    $stmt = $conn->prepare("DELETE FROM players WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows === 0) {
            respond(['success' => false, 'message' => 'Studenti nuk u gjet.'], 404);
        }
        $stmt->close();
        respond(['success' => true, 'message' => "Studenti me ID $id u fshi me sukses."]);
    } else {
        respond(['success' => false, 'message' => 'Gabim ne databaze: ' . $conn->error], 500);
    }
}

respond(['success' => false, 'message' => 'Metoda ' . $method . ' nuk mbeshetet.'], 405);
?>
