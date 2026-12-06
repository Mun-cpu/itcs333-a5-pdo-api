<?php
declare(strict_types=1); 

header('Content-Type: application/json');
require __DIR__ . '/../../src/db.php'; // check what db.php gives you (function or $pdo)

$pdo    = function_exists('db') ? db() : $pdo;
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
function validate($input, $isPartial = false) {
    $errors = [];

    // name: required (on create or when provided), string 1-100 chars
    if (!$isPartial || array_key_exists('name', $input)) {
        $name = isset($input['name']) && is_string($input['name']) ? trim($input['name']) : '';
        if ($name === '' || strlen($name) > 100) {
            $errors['name'] = 'Name is required and must be between 1 and 100 characters.';
        }
    }

    // price: required (on create or when provided), numeric, >= 0
    if (!$isPartial || array_key_exists('price', $input)) {
        $price = $input['price'] ?? null;
        if ($price === null || $price === '' || !is_numeric($price) || (float)$price < 0) {
            $errors['price'] = 'Price is required and must be a number >= 0.';
        }
    }

    // stock: optional, integer, >= 0 (default 0)
    if (array_key_exists('stock', $input) && $input['stock'] !== null && $input['stock'] !== '') {
        $validInt = filter_var($input['stock'], FILTER_VALIDATE_INT);
        if ($validInt === false || $validInt < 0) {
            $errors['stock'] = 'Stock must be an integer >= 0.';
        }
    }

    return $errors;
}

try {
    switch ($method) {
        case 'GET':
            if ($id !== null && $id !== '') {
                $stmt = $pdo->prepare("SELECT id, name, price, stock FROM items WHERE id = ?");
                $stmt->execute([$id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    respond(['error' => 'not found'], 404);
                }
                respond($row, 200);
            } else {
                $stmt = $pdo->query("SELECT id, name, price, stock FROM items ORDER BY id DESC");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                respond($rows, 200);
            }
            break;

        case 'POST':
            $errors = validate($input, false);
            if (!empty($errors)) {
                respond(['error' => 'validation', 'fields' => $errors], 422);
            }

            $name  = trim($input['name']);
            $price = (float)$input['price'];
            $stock = (isset($input['stock']) && $input['stock'] !== '' && $input['stock'] !== null)
                ? (int)$input['stock']
                : 0;

            $stmt = $pdo->prepare("INSERT INTO items (name, price, stock) VALUES (?, ?, ?)");
            $stmt->execute([$name, $price, $stock]);

            $newId = $pdo->lastInsertId();
            $fetch = $pdo->prepare("SELECT id, name, price, stock FROM items WHERE id = ?");
            $fetch->execute([$newId]);
            $newRow = $fetch->fetch(PDO::FETCH_ASSOC);

            respond($newRow, 201);
            break;

        case 'PUT':
            if ($id === null || $id === '') {
                respond(['error' => 'not found'], 404);
            }

            $check = $pdo->prepare("SELECT id, name, price, stock FROM items WHERE id = ?");
            $check->execute([$id]);
            $existing = $check->fetch(PDO::FETCH_ASSOC);

            if (!$existing) {
                respond(['error' => 'not found'], 404);
            }

            $errors = validate($input, true);
            if (!empty($errors)) {
                respond(['error' => 'validation', 'fields' => $errors], 422);
            }

            $name  = array_key_exists('name', $input) ? trim($input['name']) : $existing['name'];
            $price = array_key_exists('price', $input) ? (float)$input['price'] : (float)$existing['price'];
            $stock = (array_key_exists('stock', $input) && $input['stock'] !== '' && $input['stock'] !== null)
                ? (int)$input['stock']
                : (int)$existing['stock'];

            $stmt = $pdo->prepare("UPDATE items SET name = ?, price = ?, stock = ? WHERE id = ?");
            $stmt->execute([$name, $price, $stock, $id]);

            $fetch = $pdo->prepare("SELECT id, name, price, stock FROM items WHERE id = ?");
            $fetch->execute([$id]);
            $updatedRow = $fetch->fetch(PDO::FETCH_ASSOC);

            respond($updatedRow, 200);
            break;

        case 'DELETE':
            if ($id === null || $id === '') {
                respond(['error' => 'not found'], 404);
            }

            $check = $pdo->prepare("SELECT id FROM items WHERE id = ?");
            $check->execute([$id]);
            if (!$check->fetch()) {
                respond(['error' => 'not found'], 404);
            }

            $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
            $stmt->execute([$id]);

            respond(['deleted' => true], 200);
            break;

        default:
            respond(['error' => 'method not allowed'], 405);
    }
} catch (Exception $e) {
    respond(['error' => 'server error', 'message' => $e->getMessage()], 500);
}
<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo    = db();
$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

function sendJson($data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function validateItem(array $input, bool $isPartial = false): array {
    $errors = [];

    if (!$isPartial || array_key_exists('name', $input)) {
        $name = isset($input['name']) && is_string($input['name']) ? trim($input['name']) : '';
        if ($name === '' || strlen($name) > 100) {
            $errors['name'] = 'Name is required and must be 1-100 characters.';
        }
    }

    if (!$isPartial || array_key_exists('price', $input)) {
        $price = $input['price'] ?? null;
        if ($price === null || $price === '' || !is_numeric($price) || (float)$price < 0) {
            $errors['price'] = 'Price is required, numeric, and >= 0.';
        }
    }

    if (array_key_exists('stock', $input) && $input['stock'] !== null && $input['stock'] !== '') {
        $stock = filter_var($input['stock'], FILTER_VALIDATE_INT);
        if ($stock === false || $stock < 0) {
            $errors['stock'] = 'Stock must be an integer >= 0.';
        }
    }

    return $errors;
}

try {
    switch ($method) {
        case 'GET':
            if ($id !== null && $id !== '') {
                $stmt = $pdo->prepare("SELECT id, name, price, stock FROM items WHERE id = ?");
                $stmt->execute([$id]);
                $item = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$item) {
                    sendJson(['error' => 'not found'], 404);
                }
                sendJson($item, 200);
            }

            $stmt = $pdo->query("SELECT id, name, price, stock FROM items ORDER BY id DESC");
            sendJson($stmt->fetchAll(PDO::FETCH_ASSOC), 200);

        case 'POST':
            $errors = validateItem($input, false);
            if (!empty($errors)) {
                sendJson(['error' => 'validation', 'fields' => $errors], 422);
            }

            $name  = trim($input['name']);
            $price = (float)$input['price'];
            $stock = (isset($input['stock']) && $input['stock'] !== '' && $input['stock'] !== null)
                ? (int)$input['stock']
                : 0;

            $stmt = $pdo->prepare("INSERT INTO items (name, price, stock) VALUES (?, ?, ?)");
            $stmt->execute([$name, $price, $stock]);

            $stmt = $pdo->prepare("SELECT id, name, price, stock FROM items WHERE id = ?");
            $stmt->execute([$pdo->lastInsertId()]);
            sendJson($stmt->fetch(PDO::FETCH_ASSOC), 201);

        case 'PUT':
            if ($id === null || $id === '') {
                sendJson(['error' => 'not found'], 404);
            }

            $stmt = $pdo->prepare("SELECT id, name, price, stock FROM items WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$existing) {
                sendJson(['error' => 'not found'], 404);
            }

            $errors = validateItem($input, true);
            if (!empty($errors)) {
                sendJson(['error' => 'validation', 'fields' => $errors], 422);
            }

            $name  = array_key_exists('name', $input) ? trim($input['name']) : $existing['name'];
            $price = array_key_exists('price', $input) ? (float)$input['price'] : (float)$existing['price'];
            $stock = (array_key_exists('stock', $input) && $input['stock'] !== '' && $input['stock'] !== null)
                ? (int)$input['stock']
                : (int)$existing['stock'];

            $stmt = $pdo->prepare("UPDATE items SET name = ?, price = ?, stock = ? WHERE id = ?");
            $stmt->execute([$name, $price, $stock, $id]);

            $stmt = $pdo->prepare("SELECT id, name, price, stock FROM items WHERE id = ?");
            $stmt->execute([$id]);
            sendJson($stmt->fetch(PDO::FETCH_ASSOC), 200);

        case 'DELETE':
            if ($id === null || $id !== '' && $id === '') {
                sendJson(['error' => 'not found'], 404);
            }
            if ($id === null || $id === '') {
                sendJson(['error' => 'not found'], 404);
            }

            $stmt = $pdo->prepare("SELECT id FROM items WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                sendJson(['error' => 'not found'], 404);
            }

            $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
            $stmt->execute([$id]);
            sendJson(['deleted' => true], 200);

        default:
            sendJson(['error' => 'method not allowed'], 405);
    }
} catch (Exception $e) {
    sendJson(['error' => 'server error', 'message' => $e->getMessage()], 500);
}
