<?php
/**
 * Clase de Configuración de la Base de Datos
 * Proporciona una conexión PDO segura para MySQL en un entorno local (XAMPP).
 */

class Database {
    // Configuración de credenciales de conexión
    private $host = "localhost";
    private $db_name = "domotica_electricidad";
    private $username = "root";
    private $password = ""; // Por defecto vacío en XAMPP
    private $charset = "utf8mb4";
    private $conn;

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
            // Capturar error de conexión y detener ejecución
            error_log("Error de conexión a la base de datos: " . $exception->getMessage());
            die("Error de conexión a la base de datos. Por favor, verifique su configuración local (XAMPP/MySQL).");
        }

        return $this->conn;
    }
}
