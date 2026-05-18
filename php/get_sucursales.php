<?php
header('Content-Type: application/json');
require_once 'db.php';

// recibo el id de la bodega que viene en la URL (?bodega_id=2)
// si no existe el parámetro, queda en null
$id_bodega = $_GET['bodega_id'] ?? null;

// si no llegó el parámetro o no es un número, devuelvo vacío
if (!$id_bodega || !is_numeric($id_bodega)) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare('
    SELECT id, nombre_sucursal AS nombre 
    FROM sucursales 
    WHERE id_bodega = :id_bodega 
    ORDER BY nombre_sucursal
');

$stmt->execute([':id_bodega' => $id_bodega]);

// devuelvo todas las sucursales encontradas en JSON
echo json_encode($stmt->fetchAll());