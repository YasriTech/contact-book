<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // For local development only; restrict this in production.
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/config.php';

function respond(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function bodyData(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}', true);
    return is_array($data) ? $data : [];
}
function cleanString(array $data, string $key, int $max): string {
    $value = trim((string)($data[$key] ?? ''));
    if (mb_strlen($value) > $max) throw new InvalidArgumentException("$key is too long.");
    return $value;
}

try {
    $pdo = getPDO();
    $method = $_SERVER['REQUEST_METHOD'];
    $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;

    if ($method === 'GET') {
        if ($id) {
            $stmt = $pdo->prepare('SELECT * FROM contacts WHERE id = ?');
            $stmt->execute([$id]);
            $contact = $stmt->fetch();
            if (!$contact) respond(['success' => false, 'message' => 'Contact not found.'], 404);
            respond(['success' => true, 'contact' => $contact]);
        }
        $q = trim((string)($_GET['q'] ?? ''));
        if ($q !== '') {
            $stmt = $pdo->prepare('SELECT * FROM contacts WHERE name LIKE ? OR phone LIKE ? OR email LIKE ? ORDER BY name');
            $like = '%' . $q . '%';
            $stmt->execute([$like, $like, $like]);
        } else {
            $stmt = $pdo->query('SELECT * FROM contacts ORDER BY created_at DESC');
        }
        respond(['success' => true, 'contacts' => $stmt->fetchAll()]);
    }

    if ($method === 'POST' || $method === 'PUT') {
        $data = bodyData();
        $name = cleanString($data, 'name', 100);
        $phone = cleanString($data, 'phone', 30);
        $email = cleanString($data, 'email', 120);
        $address = cleanString($data, 'address', 180);
        if ($name === '' || $phone === '') respond(['success' => false, 'message' => 'Name and phone are required.'], 422);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) respond(['success' => false, 'message' => 'Enter a valid email address.'], 422);

        if ($method === 'POST') {
            $stmt = $pdo->prepare('INSERT INTO contacts (name, phone, email, address) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $phone, $email ?: null, $address ?: null]);
            respond(['success' => true, 'message' => 'Contact created.', 'id' => (int)$pdo->lastInsertId()], 201);
        }
        if (!$id) respond(['success' => false, 'message' => 'A valid contact ID is required.'], 400);
        $stmt = $pdo->prepare('UPDATE contacts SET name=?, phone=?, email=?, address=? WHERE id=?');
        $stmt->execute([$name, $phone, $email ?: null, $address ?: null, $id]);
        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare('SELECT id FROM contacts WHERE id=?');
            $check->execute([$id]);
            if (!$check->fetch()) respond(['success' => false, 'message' => 'Contact not found.'], 404);
        }
        respond(['success' => true, 'message' => 'Contact updated.']);
    }

    if ($method === 'DELETE') {
        if (!$id) respond(['success' => false, 'message' => 'A valid contact ID is required.'], 400);
        $stmt = $pdo->prepare('DELETE FROM contacts WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) respond(['success' => false, 'message' => 'Contact not found.'], 404);
        respond(['success' => true, 'message' => 'Contact deleted.']);
    }

    header('Allow: GET, POST, PUT, DELETE, OPTIONS');
    respond(['success' => false, 'message' => 'Method not allowed.'], 405);

} catch (InvalidArgumentException $e) {
    respond(['success' => false, 'message' => $e->getMessage()], 422);
} catch (PDOException $e) {
    // Detailed database errors are written to the PHP error log, not exposed to users.
    error_log($e->getMessage());
    respond(['success' => false, 'message' => 'Database error. Check backend/config.php and import database/contact_book.sql.'], 500);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(['success' => false, 'message' => 'Server error. Check the PHP error log.'], 500);
}
