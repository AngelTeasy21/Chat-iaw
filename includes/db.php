<?php
/**
 * Conexión a la base de datos usando PDO
 * Se utilizan prepared statements para prevenir inyección SQL
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'chat_iaw');
define('DB_USER', 'Chat_iaw');
define('DB_PASS', 'franciscofrasco');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // No mostramos el error real al usuario por seguridad
            error_log("Error de conexión DB: " . $e->getMessage());
            die(json_encode([
                'success' => false, 
                'error_code' => ERR_DB_ERROR, 
                'errors' => ['Error al conectar con la base de datos. Inténtalo más tarde.']
            ]));
        }
    }
    
    return $pdo;
}
