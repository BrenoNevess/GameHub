<?php
abstract class Conexao {
    private static $instance = null;

    public static function getInstance() {
        if (self::$instance === null) {
            $host = getenv('GAMEHUB_DB_HOST') ?: '127.0.0.1';
            $database = getenv('GAMEHUB_DB_NAME') ?: 'gamehub';
            $port = getenv('GAMEHUB_DB_PORT') ?: '3307';
            $username = getenv('GAMEHUB_DB_USER');
            $password = getenv('GAMEHUB_DB_PASSWORD');
            $username = $username === false ? 'root' : $username;
            $password = $password === false ? '' : $password;
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4;port=%s', $host, $database, $port);

            try {
                self::$instance = new PDO($dsn, $username, $password);
                self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                throw new RuntimeException('Erro ao conectar com o banco de dados.', 0, $e);
            }
        }
        return self::$instance;
    }
}
