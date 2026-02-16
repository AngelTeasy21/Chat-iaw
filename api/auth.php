<?php
/**
 * API de autenticación (AJAX)
 * Endpoints: login, register
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        echo json_encode(loginUser($username, $password));
        break;
        
    case 'register':
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        echo json_encode(registerUser($username, $password));
        break;
        
    case 'check':
        // Comprobar si el usuario tiene sesión activa
        initSession();
        if (isLoggedIn()) {
            echo json_encode(successResponse([
                'user_id'  => getCurrentUserId(),
                'username' => getCurrentUsername(),
            ]));
        } else {
            echo json_encode(errorResponse(ERR_NOT_LOGGED_IN));
        }
        break;
        
    default:
        echo json_encode(errorResponse(ERR_DB_ERROR));
        break;
}
