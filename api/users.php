<?php
/**
 * API de usuarios (AJAX)
 * Endpoints: search, list
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';

requireLogin(true);

$userId = getCurrentUserId();
$db = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    
    // ===== BUSCAR USUARIOS =====
    case 'search':
        $query = trim($_GET['q'] ?? '');
        
        if (strlen($query) < 1) {
            echo json_encode(successResponse(['users' => []]));
            break;
        }
        
        try {
            $stmt = $db->prepare("
                SELECT id, username, display_name, avatar 
                FROM usuarios 
                WHERE (username LIKE ? OR display_name LIKE ?) AND id != ?
                ORDER BY username ASC
                LIMIT 20
            ");
            $stmt->execute(['%' . $query . '%', '%' . $query . '%', $userId]);
            $users = $stmt->fetchAll();
            
            echo json_encode(successResponse(['users' => $users]));
        } catch (PDOException $e) {
            error_log("Error al buscar usuarios: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;
    
    default:
        echo json_encode(errorResponse(ERR_DB_ERROR));
        break;
}
