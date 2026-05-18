<?php
// Datos de conexión a la base de datos
$host   = 'localhost';
$port   = '5432';
$dbname = 'sistema_de_productos';
$user   = 'postgres';
$pass   = 'contraseña';
// conexión PDO a postgreSQL
try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión a la base de datos.']);
    exit;
}