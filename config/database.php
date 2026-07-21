<?php
/**
 * Clase de Configuración de la Base de Datos
 *
 * Orden de búsqueda de credenciales (primera fuente válida gana):
 *   1. Variables de entorno reales (getenv / $_ENV) — útil para Docker, Oracle Cloud, etc.
 *   2. Archivo ".env" en la RAÍZ del proyecto — útil para hosting compartido
 *      (InfinityFree, Hostinger, etc.) donde no hay forma de setear env vars.
 *   3. Valores por defecto de XAMPP — para desarrollo local sin configurar nada.
 *
 * Variables / claves esperadas:
 *   DB_HOST, DB_NAME, DB_USER, DB_PASSWORD, DB_CHARSET (opcional)
 */

class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $charset;
    private $conn;

    public function __construct() {
        // 1) Intentar desde archivo .env (si existe en la raíz del proyecto)
        $envFile = $this->loadEnvFile(dirname(__DIR__) . '/.env');

        // 2) Cada valor: env var real -> archivo .env -> default XAMPP
        $this->host     = $this->env('DB_HOST',     $envFile, 'localhost');
        $this->db_name  = $this->env('DB_NAME',     $envFile, 'domotica_electricidad');
        $this->username = $this->env('DB_USER',     $envFile, 'root');
        $this->password = $this->env('DB_PASSWORD', $envFile, '');
        $this->charset  = $this->env('DB_CHARSET',  $envFile, 'utf8mb4');
    }

    /**
     * Lee un archivo .env tipo KEY=VALUE (una por línea, # comentarios)
     * Devuelve un array asociativo o [] si el archivo no existe.
     */
    private function loadEnvFile(string $path): array {
        if (!is_readable($path)) {
            return [];
        }
        $vars = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (!str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $vars[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
        }
        return $vars;
    }

    /**
     * Resuelve un valor siguiendo la jerarquía: getenv -> $_ENV -> archivo .env -> default
     */
    private function env(string $key, array $fileVars, string $default): string {
        $fromGetenv = getenv($key);
        if ($fromGetenv !== false && $fromGetenv !== '') {
            return $fromGetenv;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }
        if (isset($fileVars[$key]) && $fileVars[$key] !== '') {
            return $fileVars[$key];
        }
        return $default;
    }

    /**
     * Obtiene la conexión PDO a la base de datos
     * @return PDO|null
     */
    public function getConnection() {
        $this->conn = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;

            $options = [
                // Reportar errores como excepciones PDO
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // Modo de obtención por defecto: Arreglo asociativo
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Desactivar emulación de sentencias preparadas para mayor seguridad
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            $this->conn = new PDO($dsn, $this->username, $this->password, $options);

        } catch (PDOException $exception) {
            // Capturar error de conexión y registrar sin exponer detalles al usuario
            error_log("Error de conexión a la base de datos: " . $exception->getMessage());
            http_response_code(503);
            die("Error de conexión a la base de datos. Por favor, verifique la configuración del servidor.");
        }

        return $this->conn;
    }
}
