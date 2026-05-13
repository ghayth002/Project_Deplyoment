<?php

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        $host   = getenv('DB_HOST')   ?: 'localhost';
        $port   = getenv('DB_PORT')   ?: '3306';
        $dbname = getenv('DB_NAME')   ?: 'greenbite';
        $user   = getenv('DB_USER')   ?: 'root';
        $pass   = getenv('DB_PASS')   ?: '';

        $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

        // NOTE: Do NOT use ATTR_PERSISTENT with proxied databases
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 15,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        ];

        // TiDB Cloud Serverless requires SSL
        if (strpos($host, 'tidbcloud') !== false) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
        }

        $attempts = 0;
        $maxAttempts = 3;

        while ($attempts < $maxAttempts) {
            try {
                $this->pdo = new PDO($dsn, $user, $pass, $options);
                break; // Success — exit loop
            } catch (PDOException $e) {
                $attempts++;
                if ($attempts >= $maxAttempts) {
                    die("Erreur de connexion à la base de données : " . $e->getMessage());
                }
                usleep(500000); // Wait 0.5s before retrying
            }
        }
    }

    public static function getInstance() {
        // Ping existing connection — reconnect if dropped
        if (self::$instance !== null) {
            try {
                self::$instance->pdo->query('SELECT 1');
            } catch (PDOException $e) {
                self::$instance = null; // Force a fresh connection
            }
        }
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance->pdo;
    }

    // Alias utilisé dans tous les contrôleurs du projet
    public static function getConnexion() {
        return self::getInstance();
    }
}
