<?php
/**
 * Sistema de autenticación y gestión de usuarios
 * Usa sesiones PHP para mantener el estado del usuario
 * 
 * Justificación del uso de sesiones en lugar de cookies:
 * - Los datos de sesión se almacenan en el servidor, no en el cliente
 * - No se puede manipular el ID de sesión fácilmente
 * - Más seguro para información sensible como IDs de usuario
 * - Se destruye automáticamente al cerrar el navegador (comportamiento predeterminado)
 */

require_once __DIR__ . '/errors.php';
require_once __DIR__ . '/db.php';

/**
 * Inicia la sesión si no está activa
 */
function initSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Valida los datos de entrada del usuario
 * 
 * @param string $username Nombre de usuario
 * @param string $password Contraseña
 * @return int Código de error combinado (0 = sin errores)
 */
function validateInput(string $username, string $password): int {
    $errorCode = 0;
    
    if (empty(trim($username))) {
        $errorCode |= ERR_USERNAME_EMPTY;
    } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $username)) {
        $errorCode |= ERR_USERNAME_INVALID;
    }
    
    if (empty($password)) {
        $errorCode |= ERR_PASSWORD_EMPTY;
    } elseif (strlen($password) < 6 || strlen($password) > 30) {
        $errorCode |= ERR_PASSWORD_LENGTH;
    }
    
    return $errorCode;
}

/**
 * Registra un nuevo usuario
 * 
 * @param string $username Nombre de usuario
 * @param string $password Contraseña en texto plano
 * @return array Respuesta con éxito o error
 */
function registerUser(string $username, string $password): array {
    // Validar datos de entrada
    $errorCode = validateInput($username, $password);
    if ($errorCode > 0) {
        return errorResponse($errorCode);
    }
    
    $username = trim($username);
    $db = getDB();
    
    // Verificar si el usuario ya existe
    $stmt = $db->prepare("SELECT id FROM usuarios WHERE username = ?");
    $stmt->execute([$username]);
    
    if ($stmt->fetch()) {
        return errorResponse(ERR_USER_EXISTS);
    }
    
    // Crear usuario con contraseña hasheada (bcrypt)
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    
    try {
        $stmt = $db->prepare("INSERT INTO usuarios (username, password) VALUES (?, ?)");
        $stmt->execute([$username, $hashedPassword]);
        
        $userId = (int)$db->lastInsertId();
        
        // Iniciar sesión automáticamente tras el registro
        initSession();
        $_SESSION['user_id'] = $userId;
        $_SESSION['username'] = $username;
        
        return successResponse([
            'message' => '¡Cuenta creada correctamente! Bienvenido/a, ' . htmlspecialchars($username) . '.',
            'user_id' => $userId,
            'username' => $username,
        ]);
    } catch (PDOException $e) {
        error_log("Error al registrar usuario: " . $e->getMessage());
        return errorResponse(ERR_DB_ERROR);
    }
}

/**
 * Inicia sesión con un usuario existente
 * 
 * @param string $username Nombre de usuario
 * @param string $password Contraseña en texto plano
 * @return array Respuesta con éxito o error
 */
function loginUser(string $username, string $password): array {
    // Validar datos de entrada
    $errorCode = 0;
    
    if (empty(trim($username))) {
        $errorCode |= ERR_USERNAME_EMPTY;
    }
    if (empty($password)) {
        $errorCode |= ERR_PASSWORD_EMPTY;
    }
    
    if ($errorCode > 0) {
        return errorResponse($errorCode);
    }
    
    $username = trim($username);
    $db = getDB();
    
    // Buscar usuario
    $stmt = $db->prepare("SELECT id, username, password FROM usuarios WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if (!$user) {
        return errorResponse(ERR_USER_NOT_FOUND);
    }
    
    // Verificar contraseña
    if (!password_verify($password, $user['password'])) {
        return errorResponse(ERR_WRONG_PASSWORD);
    }
    
    // Iniciar sesión
    initSession();
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];
    
    return successResponse([
        'message' => '¡Bienvenido/a de nuevo, ' . htmlspecialchars($user['username']) . '!',
        'user_id' => (int)$user['id'],
        'username' => $user['username'],
    ]);
}

/**
 * Comprueba si hay un usuario con sesión activa
 * 
 * @return bool True si el usuario está autenticado
 */
function isLoggedIn(): bool {
    initSession();
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Obtiene el ID del usuario actual
 * 
 * @return int|null ID del usuario o null si no hay sesión
 */
function getCurrentUserId(): ?int {
    initSession();
    return $_SESSION['user_id'] ?? null;
}

/**
 * Obtiene el nombre de usuario actual
 * 
 * @return string|null Nombre de usuario o null si no hay sesión
 */
function getCurrentUsername(): ?string {
    initSession();
    return $_SESSION['username'] ?? null;
}

/**
 * Cierra la sesión del usuario
 */
function logoutUser(): void {
    initSession();
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Requiere que el usuario esté autenticado.
 * Si es una petición AJAX, devuelve JSON de error.
 * Si es una petición normal, redirige al login.
 * 
 * @param bool $isAjax Si la petición es AJAX
 */
function requireLogin(bool $isAjax = false): void {
    if (!isLoggedIn()) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(errorResponse(ERR_NOT_LOGGED_IN));
            exit;
        } else {
            header('Location: index.php');
            exit;
        }
    }
}
