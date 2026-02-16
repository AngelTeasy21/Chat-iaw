<?php
/**
 * API de mensajes (AJAX)
 * Endpoints: conversations, get, send, delete, toggle_favorite, mark_read, accept_contact, archive_contact
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';

// Requiere autenticación para todas las acciones
requireLogin(true);

$userId = getCurrentUserId();
$db = getDB();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ===== LISTAR CONVERSACIONES =====
    case 'conversations':
        try {
            // Obtener todos los usuarios con los que se ha intercambiado mensajes
            // Incluir estado de contacto (aceptado, archivado, o desconocido)
            $stmt = $db->prepare("
                SELECT 
                    u.id,
                    u.username,
                    u.display_name,
                    u.avatar,
                    (SELECT contenido FROM mensajes 
                     WHERE (sender_id = ? AND receiver_id = u.id) OR (sender_id = u.id AND receiver_id = ?)
                     ORDER BY created_at DESC LIMIT 1) as last_message,
                    (SELECT created_at FROM mensajes 
                     WHERE (sender_id = ? AND receiver_id = u.id) OR (sender_id = u.id AND receiver_id = ?)
                     ORDER BY created_at DESC LIMIT 1) as last_message_time,
                    (SELECT COUNT(*) FROM mensajes 
                     WHERE sender_id = u.id AND receiver_id = ? AND leido = 0) as unread_count,
                    COALESCE(c.estado, 'desconocido') as contact_status
                FROM usuarios u
                LEFT JOIN contactos c ON c.user_id = ? AND c.contact_id = u.id
                WHERE u.id != ? AND (
                    u.id IN (SELECT sender_id FROM mensajes WHERE receiver_id = ?)
                    OR u.id IN (SELECT receiver_id FROM mensajes WHERE sender_id = ?)
                )
                ORDER BY last_message_time DESC
            ");
            $stmt->execute([$userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId]);
            $conversations = $stmt->fetchAll();
            
            echo json_encode(successResponse(['conversations' => $conversations]));
        } catch (PDOException $e) {
            error_log("Error al obtener conversaciones: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    // ===== OBTENER MENSAJES DE UNA CONVERSACIÓN =====
    case 'get':
        $otherUserId = (int)($_GET['user_id'] ?? 0);
        $lastId = (int)($_GET['last_id'] ?? 0);
        
        if ($otherUserId === 0) {
            echo json_encode(errorResponse(ERR_RECEIVER_NOT_FOUND));
            break;
        }
        
        try {
            // Obtener mensajes entre los dos usuarios
            if ($lastId > 0) {
                // Solo mensajes nuevos (polling)
                $stmt = $db->prepare("
                    SELECT m.id, m.sender_id, m.receiver_id, m.contenido, m.leido,
                           m.favorito_sender, m.favorito_receiver, m.created_at,
                           u.username as sender_name, u.display_name as sender_display_name, u.avatar as sender_avatar
                    FROM mensajes m
                    JOIN usuarios u ON m.sender_id = u.id
                    WHERE m.id > ?
                      AND ((m.sender_id = ? AND m.receiver_id = ?) 
                        OR (m.sender_id = ? AND m.receiver_id = ?))
                    ORDER BY m.created_at ASC
                ");
                $stmt->execute([$lastId, $userId, $otherUserId, $otherUserId, $userId]);
            } else {
                // Todos los mensajes
                $stmt = $db->prepare("
                    SELECT m.id, m.sender_id, m.receiver_id, m.contenido, m.leido,
                           m.favorito_sender, m.favorito_receiver, m.created_at,
                           u.username as sender_name, u.display_name as sender_display_name, u.avatar as sender_avatar
                    FROM mensajes m
                    JOIN usuarios u ON m.sender_id = u.id
                    WHERE (m.sender_id = ? AND m.receiver_id = ?) 
                       OR (m.sender_id = ? AND m.receiver_id = ?)
                    ORDER BY m.created_at ASC
                ");
                $stmt->execute([$userId, $otherUserId, $otherUserId, $userId]);
            }
            
            $messages = $stmt->fetchAll();
            
            // Añadir campo 'is_favorite' para simplificar el frontend
            foreach ($messages as &$msg) {
                if ((int)$msg['sender_id'] === $userId) {
                    $msg['is_favorite'] = (bool)$msg['favorito_sender'];
                } else {
                    $msg['is_favorite'] = (bool)$msg['favorito_receiver'];
                }
                $msg['is_mine'] = ((int)$msg['sender_id'] === $userId);
            }
            
            echo json_encode(successResponse(['messages' => $messages]));
        } catch (PDOException $e) {
            error_log("Error al obtener mensajes: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    // ===== ENVIAR MENSAJE =====
    case 'send':
        $receiverUsername = trim($_POST['receiver'] ?? '');
        $contenido = trim($_POST['contenido'] ?? '');
        
        $errorCode = 0;
        
        if (empty($contenido)) {
            $errorCode |= ERR_MESSAGE_EMPTY;
        }
        
        if (empty($receiverUsername)) {
            $errorCode |= ERR_RECEIVER_NOT_FOUND;
        }
        
        if ($errorCode > 0) {
            echo json_encode(errorResponse($errorCode));
            break;
        }
        
        try {
            // Buscar receptor por username o por ID
            if (is_numeric($receiverUsername)) {
                $stmt = $db->prepare("SELECT id, username FROM usuarios WHERE id = ?");
                $stmt->execute([(int)$receiverUsername]);
            } else {
                $stmt = $db->prepare("SELECT id, username FROM usuarios WHERE username = ?");
                $stmt->execute([$receiverUsername]);
            }
            $receiver = $stmt->fetch();
            
            if (!$receiver) {
                echo json_encode(errorResponse(ERR_RECEIVER_NOT_FOUND));
                break;
            }
            
            if ((int)$receiver['id'] === $userId) {
                echo json_encode(errorResponse(ERR_SELF_MESSAGE));
                break;
            }
            
            // Auto-aceptar al receiver en la lista del sender (el que envía siempre lo tiene como contacto)
            $stmt = $db->prepare("
                INSERT INTO contactos (user_id, contact_id, estado) VALUES (?, ?, 'aceptado')
                ON DUPLICATE KEY UPDATE estado = estado
            ");
            $stmt->execute([$userId, (int)$receiver['id']]);
            
            // Insertar mensaje
            $stmt = $db->prepare("
                INSERT INTO mensajes (sender_id, receiver_id, contenido) VALUES (?, ?, ?)
            ");
            $stmt->execute([$userId, (int)$receiver['id'], $contenido]);
            
            $messageId = (int)$db->lastInsertId();
            
            echo json_encode(successResponse([
                'message_id' => $messageId,
                'receiver_id' => (int)$receiver['id'],
                'info' => 'Mensaje enviado correctamente.'
            ]));
        } catch (PDOException $e) {
            error_log("Error al enviar mensaje: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    // ===== BORRAR MENSAJE (MEJORA 1) =====
    case 'delete':
        $messageId = (int)($_POST['message_id'] ?? 0);
        
        if ($messageId === 0) {
            echo json_encode(errorResponse(ERR_MESSAGE_EMPTY));
            break;
        }
        
        try {
            // Solo se puede borrar mensajes propios (enviados o recibidos)
            $stmt = $db->prepare("
                DELETE FROM mensajes 
                WHERE id = ? AND (sender_id = ? OR receiver_id = ?)
            ");
            $stmt->execute([$messageId, $userId, $userId]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode(successResponse(['info' => 'Mensaje eliminado.']));
            } else {
                echo json_encode(errorResponse(ERR_MESSAGE_EMPTY));
            }
        } catch (PDOException $e) {
            error_log("Error al borrar mensaje: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    // ===== TOGGLE FAVORITO (MEJORA 2) =====
    case 'toggle_favorite':
        $messageId = (int)($_POST['message_id'] ?? 0);
        
        if ($messageId === 0) {
            echo json_encode(errorResponse(ERR_MESSAGE_EMPTY));
            break;
        }
        
        try {
            // Determinar si el usuario es sender o receiver
            $stmt = $db->prepare("SELECT sender_id, receiver_id, favorito_sender, favorito_receiver FROM mensajes WHERE id = ?");
            $stmt->execute([$messageId]);
            $msg = $stmt->fetch();
            
            if (!$msg) {
                echo json_encode(errorResponse(ERR_MESSAGE_EMPTY));
                break;
            }
            
            if ((int)$msg['sender_id'] === $userId) {
                $newVal = $msg['favorito_sender'] ? 0 : 1;
                $stmt = $db->prepare("UPDATE mensajes SET favorito_sender = ? WHERE id = ?");
                $stmt->execute([$newVal, $messageId]);
            } elseif ((int)$msg['receiver_id'] === $userId) {
                $newVal = $msg['favorito_receiver'] ? 0 : 1;
                $stmt = $db->prepare("UPDATE mensajes SET favorito_receiver = ? WHERE id = ?");
                $stmt->execute([$newVal, $messageId]);
            } else {
                echo json_encode(errorResponse(ERR_NOT_LOGGED_IN));
                break;
            }
            
            echo json_encode(successResponse(['is_favorite' => (bool)$newVal]));
        } catch (PDOException $e) {
            error_log("Error al cambiar favorito: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    // ===== MARCAR COMO LEÍDO =====
    case 'mark_read':
        $otherUserId = (int)($_POST['user_id'] ?? 0);
        
        if ($otherUserId === 0) {
            echo json_encode(errorResponse(ERR_RECEIVER_NOT_FOUND));
            break;
        }
        
        try {
            $stmt = $db->prepare("
                UPDATE mensajes SET leido = 1 
                WHERE sender_id = ? AND receiver_id = ? AND leido = 0
            ");
            $stmt->execute([$otherUserId, $userId]);
            
            echo json_encode(successResponse(['marked' => $stmt->rowCount()]));
        } catch (PDOException $e) {
            error_log("Error al marcar leídos: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    // ===== COMPROBAR ESTADO DE LECTURA =====
    case 'check_read':
        $otherUserId = (int)($_GET['user_id'] ?? 0);
        
        if ($otherUserId === 0) {
            echo json_encode(errorResponse(ERR_RECEIVER_NOT_FOUND));
            break;
        }
        
        try {
            // Obtener IDs de mensajes enviados por mí que ya han sido leídos
            $stmt = $db->prepare("
                SELECT id FROM mensajes 
                WHERE sender_id = ? AND receiver_id = ? AND leido = 1
            ");
            $stmt->execute([$userId, $otherUserId]);
            $readIds = $stmt->fetchAll(PDO::FETCH_COLUMN); 
            
            echo json_encode(successResponse(['read_ids' => $readIds]));
        } catch (PDOException $e) {
            error_log("Error al comprobar lectura: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    // ===== ACEPTAR CONTACTO =====
    case 'accept_contact':
        $contactUserId = (int)($_POST['user_id'] ?? 0);
        
        if ($contactUserId === 0) {
            echo json_encode(errorResponse(ERR_RECEIVER_NOT_FOUND));
            break;
        }
        
        try {
            $stmt = $db->prepare("
                INSERT INTO contactos (user_id, contact_id, estado) VALUES (?, ?, 'aceptado')
                ON DUPLICATE KEY UPDATE estado = 'aceptado'
            ");
            $stmt->execute([$userId, $contactUserId]);
            
            echo json_encode(successResponse(['info' => 'Contacto aceptado.']));
        } catch (PDOException $e) {
            error_log("Error al aceptar contacto: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    // ===== ARCHIVAR CONTACTO =====
    case 'archive_contact':
        $contactUserId = (int)($_POST['user_id'] ?? 0);
        
        if ($contactUserId === 0) {
            echo json_encode(errorResponse(ERR_RECEIVER_NOT_FOUND));
            break;
        }
        
        try {
            $stmt = $db->prepare("
                INSERT INTO contactos (user_id, contact_id, estado) VALUES (?, ?, 'archivado')
                ON DUPLICATE KEY UPDATE estado = 'archivado'
            ");
            $stmt->execute([$userId, $contactUserId]);
            
            echo json_encode(successResponse(['info' => 'Contacto archivado.']));
        } catch (PDOException $e) {
            error_log("Error al archivar contacto: " . $e->getMessage());
            echo json_encode(errorResponse(ERR_DB_ERROR));
        }
        break;

    default:
        echo json_encode(errorResponse(ERR_DB_ERROR));
        break;
}
