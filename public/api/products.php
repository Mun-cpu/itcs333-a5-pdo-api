<?php
declare(strict_types=1);

header('Content-Type: application/json');
require __DIR__ . '/../../src/db.php';   // check what db.php gives you (function or $pdo)

$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// helper: send JSON + status code, then stop
function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

// helper: validate name / price / stock, return array of field errors
function validate($input) {
    $errors = [];
    // TODO: name required, 1-100 chars
    // TODO: price required, numeric, >= 0
    // TODO: stock optional, integer, >= 0 (default 0)
    return $errors;
}

switch ($method) {
    case 'GET':
        // TODO: if $id -> SELECT one (404 {"error":"not found"} if none)
        //       else -> SELECT all
        break;
    case 'POST':
        // TODO: validate -> 422 {"error":"validation","fields":{...}}
        //       INSERT, then respond(newRow, 201)
        break;
    case 'PUT':
        // TODO: 404 if id doesn't exist, 422 if invalid, else UPDATE and respond(row)
        break;
    case 'DELETE':
        // TODO: 404 if missing, else DELETE and respond(['deleted' => true])
        break;
    default:
        respond(['error' => 'method not allowed'], 405);
}


header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

// TODO: implement GET (list + ?id=), POST, PUT ?id=, DELETE ?id=
// Return the correct HTTP status codes and JSON per the contract.

http_response_code(501);
echo json_encode(['error' => 'not implemented']);
