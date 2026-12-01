<?php
// Cabeceras de red (CORS y JSON)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Conexión a Base de Datos SQLite (crea tareas.db automáticamente)
$db = new PDO('sqlite:' . __DIR__ . '/tareas.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE IF NOT EXISTS tareas (id INTEGER PRIMARY KEY AUTOINCREMENT, titulo TEXT, completada INTEGER DEFAULT 0)");

$metodo = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($metodo) {
    case 'GET':
        $stmt = $db->query("SELECT * FROM tareas ORDER BY id DESC");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;

    case 'POST':
        $stmt = $db->prepare("INSERT INTO tareas (titulo, completada) VALUES (?, 0)");
        $stmt->execute([$input['titulo']]);
        http_response_code(201);
        echo json_encode(["id" => $db->lastInsertId(), "titulo" => $input['titulo'], "completada" => 0]);
        break;

    case 'PUT':
        $stmt = $db->prepare("UPDATE tareas SET completada = ? WHERE id = ?");
        $stmt->execute([$input['completada'] ? 1 : 0, $input['id']]);
        echo json_encode(["mensaje" => "Tarea actualizada"]);
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? $input['id'];
        $stmt = $db->prepare("DELETE FROM tareas WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(["mensaje" => "Tarea eliminada"]);
        break;
}
