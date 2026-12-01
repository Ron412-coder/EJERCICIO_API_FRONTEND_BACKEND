<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$db = new PDO('sqlite:' . __DIR__ . '/tienda.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Tablas de productos y ventas
$db->exec("CREATE TABLE IF NOT EXISTS productos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre TEXT,
    categoria TEXT,
    precio REAL,
    stock INTEGER
)");

$db->exec("CREATE TABLE IF NOT EXISTS ventas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    producto_id INTEGER,
    producto_nombre TEXT,
    precio REAL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$metodo = $_SERVER['REQUEST_METHOD'];

// 1. POST: Agregar nuevo producto
if ($metodo === 'POST') {
    $datos = json_decode(file_get_contents('php://input'), true);
    $stmt = $db->prepare("INSERT INTO productos (nombre, categoria, precio, stock) VALUES (?, ?, ?, ?)");
    $stmt->execute([$datos['nombre'], $datos['categoria'], $datos['precio'], $datos['stock']]);
    http_response_code(201);
    echo json_encode(["mensaje" => "Producto agregado correctamente"]);
    exit;
}

// 2. PUT: Procesar una COMPRA con Transacción de Base de Datos
if ($metodo === 'PUT') {
    $datos = json_decode(file_get_contents('php://input'), true);
    $id = $datos['id'];

    try {
        // Iniciamos transacción: o se hacen los dos pasos o ninguno
        $db->beginTransaction();

        // Comprobamos el stock actual en el servidor
        $stmt = $db->prepare("SELECT nombre, precio, stock FROM productos WHERE id = ?");
        $stmt->execute([$id]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$producto || $producto['stock'] <= 0) {
            $db->rollBack();
            http_response_code(400);
            echo json_encode(["error" => "No queda stock disponible de este producto."]);
            exit;
        }

        // Paso A: Restar 1 unidad al stock
        $update = $db->prepare("UPDATE productos SET stock = stock - 1 WHERE id = ?");
        $update->execute([$id]);

        // Paso B: Registrar el ticket de venta en la tabla ventas
        $insertVenta = $db->prepare("INSERT INTO ventas (producto_id, producto_nombre, precio) VALUES (?, ?, ?)");
        $insertVenta->execute([$id, $producto['nombre'], $producto['precio']]);

        // Confirmamos la transacción en el disco
        $db->commit();

        echo json_encode([
            "mensaje" => "¡Compra satisfactoria! Has adquirido: " . $producto['nombre'],
            "ticket_id" => $db->lastInsertId()
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(["error" => "Error interno en la transacción."]);
    }
    exit;
}

// 3. GET: Consultar productos
$busqueda = $_GET['buscar'] ?? '';
if ($busqueda !== '') {
    $stmt = $db->prepare("SELECT * FROM productos WHERE nombre LIKE ? OR categoria LIKE ? ORDER BY id DESC");
    $termino = "%" . $busqueda . "%";
    $stmt->execute([$termino, $termino]);
} else {
    $stmt = $db->query("SELECT * FROM productos ORDER BY id DESC");
}

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
