<?php
header('Content-Type: application/json');
require_once 'db.php';

// traigo las monedas y materiales en consultas separadas
// pero las devuelvo juntas en una sola respuesta
$monedas    = $pdo->query('SELECT id, nombre_moneda FROM tipo_moneda ORDER BY nombre_moneda')->fetchAll();
$materiales = $pdo->query('SELECT id, nombre_material FROM materiales ORDER BY nombre_material')->fetchAll();

// armo un objeto JSON con ambos arrays adentro
echo json_encode([
    'monedas'    => $monedas,
    'materiales' => $materiales,
]);