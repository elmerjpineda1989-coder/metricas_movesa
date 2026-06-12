<?php
namespace app\Core;

use PDO;
use PDOException;

class Database {
    private static $instance = null;
    private $connection;

    private $host;
    private $db_name;
    private $username;
    private $password;

    private function __construct() {
        // Credenciales fuera del código: config.local.php (ignorado por git).
        // Si no existe (p. ej. un clon recién bajado), se usa la plantilla de ejemplo.
        $localCfg   = __DIR__ . '/config.local.php';
        $exampleCfg = __DIR__ . '/config.example.php';
        $config = file_exists($localCfg) ? require $localCfg : require $exampleCfg;

        $this->host     = $config['host'];
        $this->db_name  = $config['db_name'];
        $this->username = $config['username'];
        $this->password = $config['password'];

        try {
            $dsn = "sqlsrv:Server=" . $this->host . ";Database=" . $this->db_name . ";TrustServerCertificate=1";
            $this->connection = new PDO($dsn, $this->username, $this->password);

            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            // Force ISO date format and English language to avoid locale-dependent
            // date/number formatting when Windows or SQL Server is set to Spanish.
            $this->connection->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
        } catch (PDOException $exception) {
            $this->connection = null;
            $this->lastError = $exception->getMessage();
        }
    }

    private $lastError = null;

    public function getLastError() {
        return $this->lastError;
    }

    public static function getInstance() {
        if (!self::$instance) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }
}
