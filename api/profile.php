<?php
/**
 * API de perfil de usuario (AJAX)
 * Endpoints: get, update_display_name, upload_avatar
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';

requireLogin(true);

$userId = getCurrentUserId();
$db = getDB();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ===== OBTENER PERFIL =====
    case 'get':
        try {
            $stmt = $db->prepare("SELECT id, username, display_name, avatar FROM usuarios WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            echo json_encode(successResponse([
                'user' => [
                    'id' => (int)$user['id'],
                    'username' => $user['username'],
                    'display_name' => $user['display_name'],
                    'avatar' => $user['avatar'],
                ]
            ]));
        } catch (PDOException $e) {
            error_log("Error al obtener perfil: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    // ===== ACTUALIZAR NOMBRE PARA MOSTRAR =====
    case 'update_display_name':
        $displayName = trim($_POST['display_name'] ?? '');
        
        // Permite vacío para resetear al username original
        if (strlen($displayName) > 100) {
            echo json_encode(errorResponse(ERR_USERNAME_INVALID));
            break;
        }
        
        try {
            $stmt = $db->prepare("UPDATE usuarios SET display_name = ? WHERE id = ?");
            $stmt->execute([$displayName ?: null, $userId]);
            
            echo json_encode(successResponse([
                'display_name' => $displayName ?: null,
                'info' => 'Nombre actualizado correctamente.'
            ]));
        } catch (PDOException $e) {
            error_log("Error al actualizar nombre: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    // ===== SUBIR AVATAR =====
    case 'upload_avatar':
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(errorResponse(ERR_MESSAGE_EMPTY));
            break;
        }
        
        $file = $_FILES['avatar'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 2 * 1024 * 1024; // 2MB
        
        // Validar tipo
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        
        if (!in_array($mimeType, $allowedTypes)) {
            echo json_encode(errorResponse(ERR_USERNAME_INVALID)); // Reutilizamos código
            break;
        }
        
        // Validar tamaño
        if ($file['size'] > $maxSize) {
            echo json_encode(errorResponse(ERR_PASSWORD_LENGTH)); // Reutilizamos código
            break;
        }
        
        // Generar nombre único
        $ext = match($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
            default      => 'jpg',
        };
        $filename = 'avatar_' . $userId . '_' . time() . '.' . $ext;
        $uploadPath = __DIR__ . '/../uploads/avatars/' . $filename;
        
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            echo json_encode(errorResponse(ERR_DB_ERROR));
            break;
        }
        
        // Borrar avatar anterior si existe
        try {
            $stmt = $db->prepare("SELECT avatar FROM usuarios WHERE id = ?");
            $stmt->execute([$userId]);
            $oldAvatar = $stmt->fetchColumn();
            
            if ($oldAvatar) {
                $oldPath = __DIR__ . '/../uploads/avatars/' . $oldAvatar;
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }
            
            // Guardar nuevo avatar
            $stmt = $db->prepare("UPDATE usuarios SET avatar = ? WHERE id = ?");
            $stmt->execute([$filename, $userId]);
            
            echo json_encode(successResponse([
                'avatar' => $filename,
                'avatar_url' => 'uploads/avatars/' . $filename,
                'info' => 'Foto de perfil actualizada.'
            ]));
        } catch (PDOException $e) {
            error_log("Error al guardar avatar: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    // ===== ELIMINAR AVATAR =====
    case 'remove_avatar':
        try {
            $stmt = $db->prepare("SELECT avatar FROM usuarios WHERE id = ?");
            $stmt->execute([$userId]);
            $oldAvatar = $stmt->fetchColumn();
            
            if ($oldAvatar) {
                $oldPath = __DIR__ . '/../uploads/avatars/' . $oldAvatar;
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }
            
            $stmt = $db->prepare("UPDATE usuarios SET avatar = NULL WHERE id = ?");
            $stmt->execute([$userId]);
            
            echo json_encode(successResponse(['info' => 'Foto de perfil eliminada.']));
        } catch (PDOException $e) {
            error_log("Error al eliminar avatar: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    default:
        echo json_encode(errorResponse(ERR_DB_ERROR));
        break;
}
