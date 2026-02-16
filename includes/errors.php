<?php
/**
 * Sistema de gestión de errores con potencias de 2
 * Permite combinar múltiples errores usando operaciones bitwise
 * 
 * Ejemplo: error_code = 5 (binario 0101) = ERR_USERNAME_EMPTY + ERR_USERNAME_INVALID
 */

// Códigos de error (potencias de 2)
define('ERR_USERNAME_EMPTY',      1);    // 2^0
define('ERR_PASSWORD_EMPTY',      2);    // 2^1
define('ERR_USERNAME_INVALID',    4);    // 2^2
define('ERR_PASSWORD_LENGTH',     8);    // 2^3
define('ERR_USER_EXISTS',         16);   // 2^4
define('ERR_USER_NOT_FOUND',      32);   // 2^5
define('ERR_WRONG_PASSWORD',      64);   // 2^6
define('ERR_NOT_LOGGED_IN',       128);  // 2^7
define('ERR_RECEIVER_NOT_FOUND',  256);  // 2^8
define('ERR_MESSAGE_EMPTY',       512);  // 2^9
define('ERR_SELF_MESSAGE',        1024); // 2^10
define('ERR_DB_ERROR',            2048); // 2^11

// Mensajes de error legibles para el usuario
$ERROR_MESSAGES = [
    ERR_USERNAME_EMPTY     => 'El nombre de usuario no puede estar vacío.',
    ERR_PASSWORD_EMPTY     => 'La contraseña no puede estar vacía.',
    ERR_USERNAME_INVALID   => 'El nombre de usuario solo puede contener letras y números.',
    ERR_PASSWORD_LENGTH    => 'La contraseña debe tener entre 6 y 30 caracteres.',
    ERR_USER_EXISTS        => 'Ese nombre de usuario ya está en uso.',
    ERR_USER_NOT_FOUND     => 'No se encontró ningún usuario con ese nombre.',
    ERR_WRONG_PASSWORD     => 'La contraseña es incorrecta.',
    ERR_NOT_LOGGED_IN      => 'Debes iniciar sesión para acceder a esta página.',
    ERR_RECEIVER_NOT_FOUND => 'El destinatario no existe.',
    ERR_MESSAGE_EMPTY      => 'El mensaje no puede estar vacío.',
    ERR_SELF_MESSAGE       => 'No puedes enviarte mensajes a ti mismo.',
    ERR_DB_ERROR           => 'Error en la base de datos. Inténtalo más tarde.',
];

/**
 * Decodifica un código de error combinado y devuelve los mensajes correspondientes
 * 
 * @param int $errorCode Código de error combinado (bitwise OR)
 * @return array Lista de mensajes de error
 */
function decodeErrors(int $errorCode): array {
    global $ERROR_MESSAGES;
    $errors = [];
    
    foreach ($ERROR_MESSAGES as $code => $message) {
        if ($errorCode & $code) {
            $errors[] = $message;
        }
    }
    
    return $errors;
}

/**
 * Genera una respuesta JSON de error
 * 
 * @param int $errorCode Código de error combinado
 * @return array Array con success=false, código y mensajes
 */
function errorResponse(int $errorCode): array {
    return [
        'success'    => false,
        'error_code' => $errorCode,
        'errors'     => decodeErrors($errorCode),
    ];
}

/**
 * Genera una respuesta JSON de éxito
 * 
 * @param array $data Datos adicionales
 * @return array Array con success=true y datos
 */
function successResponse(array $data = []): array {
    return array_merge(['success' => true], $data);
}
