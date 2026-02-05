<?php
define('DB_FILE', __DIR__ . '/data/pastes.db');

$db = new PDO('sqlite:' . DB_FILE);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$code = $_GET['id'] ?? '';

$stmt = $db->prepare("SELECT content FROM pastes WHERE code = ?");
$stmt->execute([$code]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    http_response_code(404);
    exit('Not found');
}

header('Content-Type: text/plain; charset=utf-8');
echo $row['content'];
