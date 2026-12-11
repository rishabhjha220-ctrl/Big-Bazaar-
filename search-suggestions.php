<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$query = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($query) < 2 || mb_strlen($query) > 80) {
    echo json_encode([]);
    exit;
}
$statement = database()->prepare(
    'SELECT name FROM products WHERE status = "active" AND name LIKE ?
     ORDER BY is_featured DESC, name ASC LIMIT 8'
);
$statement->execute(['%' . $query . '%']);
echo json_encode($statement->fetchAll(PDO::FETCH_COLUMN), JSON_UNESCAPED_UNICODE);
