<?php
declare(strict_types=1); 

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo    = db();
$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

function respond($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function validateProduct(array $input, bool $isPartial = false): array {
    $errors = [];

    // name: required, 1-100 chars
    if (!$isPartial || array_key_exists('name', $input)) {
        $name = isset($input['name']) && is_string($input['name']) ? trim($input['name']) : '';
        $len  = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
        if ($name === '' || $len < 1 || $len > 100) {
            $errors['name'] = 'Name is required and must be 1-100 characters.';
        }
    }

    // price: required, number >= 0
    if (!$isPartial || array_key_exists('price', $input)) {
        $price = $input['price'] ?? null;
        if ($price === null || $price === '' || is_bool($price) || !is_numeric($price) || !is_finite((float)$price) || (float)$price < 0) {
            $errors['price'] = 'Price is required and must be a number >= 0.';
        }
    }

    // stock: optional int >= 0 (default 0)
    if (array_key_exists('stock', $input) && $input['stock'] !== null && $input['stock'] !== '') {
        if (is_bool($input['stock'])) {
            $errors['stock'] = 'Stock must be an integer >= 0.';
        } else {
            $stock = filter_var($input['stock'], FILTER_VALIDATE_INT);
            if ($stock === false || $stock < 0) {
                $errors['stock'] = 'Stock must be an integer >= 0.';
            }
        }
    }

    return $errors;
}

try {
    switch ($method) {
        case 'GET':
            if ($id !== null && $id !== '') {
                $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
                $stmt->execute([$id]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    respond(['error' => 'not found'], 404);
                }

                $product['id']    = (int)$product['id'];
                $product['price'] = (float)$product['price'];
                $product['stock'] = (int)$product['stock'];
                respond($product, 200);
            }

            $stmt = $pdo->query('SELECT id, name, price, stock FROM products ORDER BY id ASC');
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($products as &$p) {
                $p['id']    = (int)$p['id'];
                $p['price'] = (float)$p['price'];
                $p['stock'] = (int)$p['stock'];
            }
            unset($p);

            respond($products, 200);

        case 'POST':
            $errors = validateProduct($input, false);
            if (!empty($errors)) {
                respond(['error' => 'validation', 'fields' => $errors], 422);
            }

            $name  = trim($input['name']);
            $price = (float)$input['price'];
            $stock = (array_key_exists('stock', $input) && $input['stock'] !== '' && $input['stock'] !== null)
                ? (int)$input['stock']
                : 0;

            $stmt = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)');
            $stmt->execute([$name, $price, $stock]);

            $newId = (int)$pdo->lastInsertId();
            $fetch = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
            $fetch->execute([$newId]);
            $created = $fetch->fetch(PDO::FETCH_ASSOC);

            if ($created) {
                $created['id']    = (int)$created['id'];
                $created['price'] = (float)$created['price'];
                $created['stock'] = (int)$created['stock'];
            }

            respond($created, 201);

        case 'PUT':
            if ($id === null || $id === '') {
                respond(['error' => 'not found'], 404);
            }

            $check = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
            $check->execute([$id]);
            $existing = $check->fetch(PDO::FETCH_ASSOC);

            if (!$existing) {
                respond(['error' => 'not found'], 404);
            }

            $errors = validateProduct($input, true);
            if (!empty($errors)) {
                respond(['error' => 'validation', 'fields' => $errors], 422);
            }

            $name  = array_key_exists('name', $input) ? trim($input['name']) : $existing['name'];
            $price = array_key_exists('price', $input) ? (float)$input['price'] : (float)$existing['price'];
            $stock = (array_key_exists('stock', $input) && $input['stock'] !== '' && $input['stock'] !== null)
                ? (int)$input['stock']
                : (int)$existing['stock'];

            $stmt = $pdo->prepare('UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?');
            $stmt->execute([$name, $price, $stock, $id]);

            $fetch = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
            $fetch->execute([$id]);
            $updated = $fetch->fetch(PDO::FETCH_ASSOC);

            if ($updated) {
                $updated['id']    = (int)$updated['id'];
                $updated['price'] = (float)$updated['price'];
                $updated['stock'] = (int)$updated['stock'];
            }

            respond($updated, 200);

        case 'DELETE':
            if ($id === null || $id === '') {
                respond(['error' => 'not found'], 404);
            }

            $check = $pdo->prepare('SELECT id FROM products WHERE id = ?');
            $check->execute([$id]);
            if (!$check->fetch()) {
                respond(['error' => 'not found'], 404);
            }

            $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $stmt->execute([$id]);

            respond(['deleted' => true], 200);

        default:
            respond(['error' => 'method not allowed'], 405);
    }
} catch (Throwable $e) {
    respond(['error' => 'server error', 'message' => $e->getMessage()], 500);
}
