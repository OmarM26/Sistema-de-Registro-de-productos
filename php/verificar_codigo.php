<?php
header('Content-Type: application/json');
require_once 'db.php';
// recibo el código que manda el JS en la URL
$codigo = trim($_GET['codigo'] ?? '');
// si no llegó el código devuelvo que no existe y termino
if (!$codigo) {
    echo json_encode(['existe' => false]);
    exit;
}
// verifico que exista al menos 1 producto con el codigo
$stmt = $pdo->prepare('SELECT 1 FROM productos WHERE codigo_producto = :codigo');
$stmt->execute([':codigo' => $codigo]);
echo json_encode(['existe' => (bool) $stmt->fetch()]);