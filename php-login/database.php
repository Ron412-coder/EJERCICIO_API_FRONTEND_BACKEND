<?php
try {
    // Crea el archivo de base de datos php_login_database.sqlite
    $conn = new PDO('sqlite:' . __DIR__ . '/php_login_database.sqlite');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Crea la tabla 'users' con las 3 columnas: id, email y password
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL
    )";
    
    $conn->exec($sql);

} catch (PDOException $e) {
    die('Error de conexión: ' . $e->getMessage());
}
?>
