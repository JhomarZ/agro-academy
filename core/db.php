<?php
/**
 * core/db.php
 * Clase DB — singleton PDO con prepared statements obligatorios.
 * Todos los métodos de acceso son estáticos para uso cómodo en toda la app.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/config.php';

class DB
{
    private static $instance = null;
    private $pdo;

    // ─── Constructor privado ──────────────────────────────────────────────────

    private function __construct()
    {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );

        $options = array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        );

        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            $message = ENV === 'development'
                ? 'Error de conexión BD: ' . $e->getMessage()
                : 'Error interno del servidor. Intenta más tarde.';
            http_response_code(500);
            exit($message);
        }
    }

    private function __clone() {}

    public function __wakeup()
    {
        throw new RuntimeException('No se puede deserializar el singleton DB.');
    }

    // ─── Singleton ────────────────────────────────────────────────────────────

    /**
     * Devuelve la única instancia de DB.
     *
     * @return DB
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // ─── Métodos estáticos de acceso ──────────────────────────────────────────

    /**
     * Ejecuta un prepared statement y devuelve el PDOStatement.
     * Úsalo para INSERT, UPDATE, DELETE o cuando necesites el statement completo.
     *
     * @param string $sql
     * @param array  $params
     * @return PDOStatement
     */
    public static function query($sql, $params = array())
    {
        $stmt = self::getInstance()->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Ejecuta un SELECT y devuelve todas las filas como array asociativo.
     *
     * @param string $sql
     * @param array  $params
     * @return array
     */
    public static function fetchAll($sql, $params = array())
    {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * Ejecuta un SELECT y devuelve solo la primera fila, o null si no hay resultados.
     *
     * @param string $sql
     * @param array  $params
     * @return array|null
     */
    public static function fetchOne($sql, $params = array())
    {
        $row = self::query($sql, $params)->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Devuelve el ID generado por el último INSERT.
     *
     * @return string
     */
    public static function lastInsertId()
    {
        return self::getInstance()->pdo->lastInsertId();
    }

    /**
     * Inicia una transacción.
     *
     * @return bool
     */
    public static function beginTransaction()
    {
        return self::getInstance()->pdo->beginTransaction();
    }

    /**
     * Confirma la transacción activa.
     *
     * @return bool
     */
    public static function commit()
    {
        return self::getInstance()->pdo->commit();
    }

    /**
     * Revierte la transacción activa.
     *
     * @return bool
     */
    public static function rollback()
    {
        return self::getInstance()->pdo->rollBack();
    }
}
