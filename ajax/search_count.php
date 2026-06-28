<?php
declare(strict_types=1);

// This small endpoint is used by JavaScript on the homepage.
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');
$fuel = (int) ($_GET['fuel_type_id'] ?? 0);
$status = $_GET['status'] ?? '';
$statuses = fuel_status_options();

$sql = 'SELECT COUNT(DISTINCT s.station_id)
        FROM stations s
        LEFT JOIN fuel_status fs ON fs.station_id = s.station_id
        WHERE s.is_active = 1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (s.name LIKE ? OR s.address LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($fuel > 0) {
    $sql .= ' AND fs.fuel_type_id = ?';
    $params[] = $fuel;
}

if (in_array($status, $statuses, true)) {
    $sql .= ' AND fs.availability_status = ?';
    $params[] = $status;
}

$stmt = db()->prepare($sql);
$stmt->execute($params);

echo json_encode(['count' => (int) $stmt->fetchColumn()]);
