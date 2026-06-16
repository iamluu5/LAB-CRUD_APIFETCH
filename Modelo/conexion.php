<?php
/**
 * ============================================================
 *  ARCHIVO: Modelo/conexion.php
 *  DESCRIPCIÓN: Clase DB — maneja la conexión a MySQL con PDO.
 *               Implementa patrón Singleton para reutilizar
 *               una sola conexión durante toda la petición.
 * ============================================================
 */

class DB {

    // ── Credenciales de conexión ──────────────────────────────
    private static string $host   = "localhost";
    private static string $dbname = "productosbd";
    private static string $user   = "root";   
    private static string $pass   = "";        

    // Almacena la única instancia de PDO (patrón Singleton)
    private static ?PDO $instancia = null;

    // ── Constructor privado: nadie puede hacer "new DB()" ─────
    private function __construct() {}

    // ─────────────────────────────────────────────────────────
    //  getConexion()
    //  Retorna la conexión PDO. Si no existe, la crea.
    //  Así solo se abre UNA conexión por petición HTTP.
    // ─────────────────────────────────────────────────────────
    public static function getConexion(): PDO {

        if (self::$instancia === null) {
            try {
                $dsn = "mysql:host=" . self::$host
                     . ";dbname=" . self::$dbname
                     . ";charset=utf8";

                self::$instancia = new PDO($dsn, self::$user, self::$pass, [
                    // Lanza excepciones en lugar de retornar false silenciosamente
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    // Retorna filas como arrays asociativos por defecto
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Desactiva emulación de prepared statements (más seguro)
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);

            } catch (PDOException $e) {
                // No exponemos el mensaje real al cliente (OWASP A09 – Logging)
                error_log("DB Error: " . $e->getMessage());
                http_response_code(500);
                echo json_encode([
                    "success" => false,
                    "message" => "Error interno de conexión. Contacta al administrador."
                ]);
                exit;
            }
        }

        return self::$instancia;
    }

    // ─────────────────────────────────────────────────────────
    //  insertSeguro($sql, $params)
    //  Ejecuta un INSERT con prepared statements.
    //  Retorna el ID del registro recién insertado.
    //  $params → array de valores, ej: [":codigo" => "P001"]
    // ─────────────────────────────────────────────────────────
    public static function insertSeguro(string $sql, array $params = []): int {
        $pdo  = self::getConexion();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $pdo->lastInsertId();
    }

    // ─────────────────────────────────────────────────────────
    //  updateSeguro($sql, $params)
    //  Ejecuta un UPDATE/DELETE con prepared statements.
    //  Retorna el número de filas afectadas.
    // ─────────────────────────────────────────────────────────
    public static function updateSeguro(string $sql, array $params = []): int {
        $stmt = self::getConexion()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    // ─────────────────────────────────────────────────────────
    //  query($sql, $params)
    //  Ejecuta un SELECT y retorna todas las filas como array.
    // ─────────────────────────────────────────────────────────
    public static function query(string $sql, array $params = []): array {
        $stmt = self::getConexion()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
