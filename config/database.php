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

        try {
            $this->pdo = new PDO(
                "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
        } catch (PDOException $e) {
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        }
    }

    public static function getInstance() {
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
