<?php
/* ============================================================
 *  Conexion a MySQL (XAMPP)
 *  Ajusta usuario/clave si tu XAMPP los tiene personalizados.
 * ============================================================ */

$DB_HOST = '127.0.0.1';
$DB_NAME = 'movesa_extrapiso';
$DB_USER = 'root';
$DB_PASS = '';          // XAMPP por defecto: vacio
$DB_PORT = 3306;

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Error de conexion a la base de datos: ' . htmlspecialchars($e->getMessage()));
}
