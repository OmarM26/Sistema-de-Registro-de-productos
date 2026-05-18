<?php
header('Content-Type: application/json');
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido.']);
    exit;
}
$codigo = trim($_POST['codigo'] ?? '');
$nombre = trim($_POST['nombre'] ?? '');
$id_bodega = $_POST['bodega_id'] ?? '';
$id_sucursal = $_POST['sucursal_id'] ?? '';
$id_moneda = $_POST['moneda_id'] ?? '';
$precio = $_POST['precio'] ?? '';
$descripcion = trim($_POST['descripcion'] ?? '');
$materiales = $_POST['materiales'] ?? []; // llega como array de ids

// vuelvo a validar
$errores = [];

if (!preg_match('/^(?=.*[a-zA-Z])(?=.*[0-9])[a-zA-Z0-9]{5,15}$/', $codigo))
    $errores[] = 'Código inválido.';

// mb_strlen cuenta bien los caracteres con tildes y ñ
if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 50)
    $errores[] = 'Nombre debe tener entre 2 y 50 caracteres.';

// verifico que los ids sean números válidos
if (!is_numeric($id_bodega)) $errores[] = 'Bodega inválida.';
if (!is_numeric($id_sucursal)) $errores[] = 'Sucursal inválida.';
if (!is_numeric($id_moneda)) $errores[] = 'Moneda inválida.';

if (!preg_match('/^\d+(\.\d{1,2})?$/', $precio) || floatval($precio) < 0)
    $errores[] = 'El precio del producto debe ser un número positivo con hasta dos decimales.';

if (mb_strlen($descripcion) < 10 || mb_strlen($descripcion) > 1000)
    $errores[] = 'Descripción debe tener entre 10 y 1000 caracteres.';

if (count($materiales) < 2)
    $errores[] = 'Debes seleccionar al menos 2 materiales.';

// si hay errores los devuelvo todos y termino
if (!empty($errores)) {
    http_response_code(422);
    echo json_encode(['errores' => $errores]);
    exit;
}

$stmt = $pdo->prepare('SELECT id FROM productos WHERE codigo_producto = :codigo');
$stmt->execute([':codigo' => $codigo]);
if ($stmt->fetch()) {
    http_response_code(422);
    echo json_encode(['errores' => ['El código de producto ya existe.']]);
    exit;
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('
        INSERT INTO productos 
            (codigo_producto, nombre_producto, id_bodega, id_sucursal, id_moneda, precio, descripcion)
        VALUES 
            (:codigo, :nombre, :id_bodega, :id_sucursal, :id_moneda, :precio, :descripcion)
        RETURNING id
    ');
    $stmt->execute([
        ':codigo' => $codigo,
        ':nombre' => $nombre,
        ':id_bodega' => $id_bodega,
        ':id_sucursal' => $id_sucursal,
        ':id_moneda' => $id_moneda,
        ':precio' => $precio,
        ':descripcion' => $descripcion,
    ]);
    $producto_id = $stmt->fetchColumn();

    // inserto cada material seleccionado en la tabla intermedia
    $stmt_mat = $pdo->prepare('
        INSERT INTO producto_materiales (id_productos, id_materiales)
        VALUES (:id_productos, :id_materiales)
    ');
    foreach ($materiales as $material_id) {
        if (!is_numeric($material_id)) continue; // salto si el valor no es número
        $stmt_mat->execute([
            ':id_productos' => $producto_id,
            ':id_materiales' => $material_id,
        ]);
    }

    // confirmo los cambios en la BD
    $pdo->commit();
    echo json_encode(['success' => true, 'mensaje' => 'Producto guardado correctamente.']);

} catch (PDOException $e) {
    // si algo falla deshago todo y devuelvo error
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Error al guardar el producto.']);
}