<?php

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        // Read from environment variables (set in Render dashboard or .env)
        $host   = getenv('DB_HOST')   ?: 'localhost';
        $port   = getenv('DB_PORT')   ?: '3306';
        $dbname = getenv('DB_NAME')   ?: 'greenbite';
        $user   = getenv('DB_USER')   ?: 'root';
        $pass   = getenv('DB_PASS')   ?: '';

        $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 10,
            PDO::ATTR_PERSISTENT         => true,   // Keep connection alive
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4, wait_timeout=28800",
        ];

        // Enable SSL for remote connections (Railway, etc.)
        if ($host !== 'localhost' && $host !== '127.0.0.1') {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }

        try {
            $this->pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        }
    }

    public static function getInstance() {
        // Reset instance if connection was lost (MySQL gone away)
        if (self::$instance) {
            try {
                self::$instance->pdo->query('SELECT 1');
            } catch (PDOException $e) {
                self::$instance = null; // Force reconnect
            }
        }
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance->pdo;
    }

    // Alias utilisé dans tous les contrôleurs du projet
    public static function getConnexion() {
        return self::getInstance();
    }
}
