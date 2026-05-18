<?php
header('Content-Type: application/json');
require_once 'db.php';

// le pongo alias a las bodegas para que el JS lo reciba como nombre asi se trabajan mas facil
$stmt   = $pdo->query('SELECT id, nombre_bodega AS nombre FROM bodegas ORDER BY nombre_bodega');
$bodegas = $stmt->fetchAll();

// convierto el array a JSON y lo envío al navegador
echo json_encode($bodegas);