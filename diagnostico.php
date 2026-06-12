<?php
/**
 * Página de diagnóstico de conexión — SOLO USO INTERNO.
 * Abrir en: http://localhost/metricas/diagnostico.php
 */

echo "<pre style='font-family:monospace;font-size:14px;padding:20px'>";
echo "=== DIAGNÓSTICO METRICAS ===\n\n";

// 1. Extensiones PHP necesarias
echo "--- Extensiones PHP ---\n";
$exts = ['pdo', 'pdo_sqlsrv', 'sqlsrv'];
foreach ($exts as $ext) {
    $loaded = extension_loaded($ext);
    echo ($loaded ? "[OK] " : "[FALTA] ") . $ext . "\n";
}

echo "\n--- Versión PHP ---\n";
echo "PHP " . phpversion() . "\n";
echo "Archivo php.ini: " . php_ini_loaded_file() . "\n";

echo "\n--- Drivers PDO disponibles ---\n";
foreach (PDO::getAvailableDrivers() as $d) {
    echo "  " . $d . "\n";
}

// 2. Intento de conexión
echo "\n--- Prueba de conexión a SQL Server (192.168.1.3) ---\n";
if (!extension_loaded('pdo_sqlsrv')) {
    echo "[ERROR] El driver pdo_sqlsrv NO está cargado en PHP.\n";
    echo "        Solución: ver instrucciones al final de esta página.\n";
} else {
    try {
        $dsn = "sqlsrv:Server=192.168.1.3;Database=MOVESA;TrustServerCertificate=1";
        $pdo = new PDO($dsn, 'rjovel', 'Jovelo32');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");

        $row = $pdo->query("SELECT @@VERSION AS ver, GETDATE() AS now")->fetch(PDO::FETCH_ASSOC);
        echo "[OK] Conexión exitosa.\n";
        echo "     SQL Server: " . substr($row['ver'], 0, 80) . "...\n";
        echo "     Fecha SQL:  " . $row['now'] . "\n";

        // Probar FORMAT vs CONVERT
        $r2 = $pdo->query("SELECT FORMAT(GETDATE(),'yyyy-MM-dd') AS f1, CONVERT(VARCHAR(10),GETDATE(),120) AS f2")->fetch(PDO::FETCH_ASSOC);
        echo "     FORMAT():  " . $r2['f1'] . "\n";
        echo "     CONVERT():  " . $r2['f2'] . "\n";

    } catch (PDOException $e) {
        echo "[ERROR] No se pudo conectar:\n";
        echo "        " . $e->getMessage() . "\n";
    }
}

// 3. Instrucciones si falta el driver
if (!extension_loaded('pdo_sqlsrv')) {
    echo "\n=== INSTRUCCIONES PARA INSTALAR EL DRIVER ===\n";
    $bits = PHP_INT_SIZE === 8 ? 'x64' : 'x86';
    $ver  = PHP_MAJOR_VERSION . PHP_MINOR_VERSION;
    echo "PHP: " . phpversion() . " ({$bits})\n";
    echo "Necesitas descargar los drivers de Microsoft para PHP " . PHP_MAJOR_VERSION . ".x:\n";
    echo "  https://learn.microsoft.com/en-us/sql/connect/php/download-drivers-php-sql-server\n\n";
    echo "Archivos a copiar a la carpeta 'ext' de PHP:\n";
    echo "  php_sqlsrv_{$ver}_ts_{$bits}.dll\n";
    echo "  php_pdo_sqlsrv_{$ver}_ts_{$bits}.dll\n\n";
    echo "Carpeta ext de PHP: " . PHP_EXTENSION_DIR . "\n\n";
    echo "Líneas a agregar en php.ini (" . php_ini_loaded_file() . "):\n";
    echo "  extension=php_sqlsrv_{$ver}_ts_{$bits}.dll\n";
    echo "  extension=php_pdo_sqlsrv_{$ver}_ts_{$bits}.dll\n\n";
    echo "Después reiniciar Apache desde el panel de XAMPP.\n";
}

echo "\n=== FIN DEL DIAGNÓSTICO ===\n";
echo "</pre>";
