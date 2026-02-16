<?php
/**
 * Página principal del chat
 * Requiere sesión activa, de lo contrario redirige al login
 */
require_once __DIR__ . '/includes/auth.php';

requireLogin(false);

$userId = getCurrentUserId();
$username = getCurrentUsername();

// Obtener datos completos del usuario
$db = getDB();
$stmt = $db->prepare("SELECT display_name, avatar FROM usuarios WHERE id = ?");
$stmt->execute([$userId]);
$userData = $stmt->fetch();
$displayName = $userData['display_name'] ?? '';
$avatar = $userData['avatar'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Chat IAW - Tu buzón de mensajes">
    <title>Chat IAW - <?php echo htmlspecialchars($username); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
</head>
<body class="chat-page">
    <div class="chat-app">

        <!-- ===== SIDEBAR ===== -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="user-info">
                    <?php if ($avatar): ?>
                        <img class="user-avatar user-avatar-img" id="my-avatar" src="uploads/avatars/<?php echo htmlspecialchars($avatar); ?>" alt="Avatar">
                    <?php else: ?>
                        <div class="user-avatar" id="my-avatar"><?php echo strtoupper(substr($displayName ?: $username, 0, 1)); ?></div>
                    <?php endif; ?>
                    <div class="user-details">
                        <span class="user-name" id="my-display-name"><?php echo htmlspecialchars($displayName ?: $username); ?></span>
                        <span class="user-status">En línea</span>
                    </div>
                </div>
                <div class="sidebar-actions">
                    <button class="icon-btn" id="btn-new-chat" title="Nueva conversación">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            <line x1="12" y1="8" x2="12" y2="14"/>
                            <line x1="9" y1="11" x2="15" y2="11"/>
                        </svg>
                    </button>
                    <button class="icon-btn" id="btn-settings" title="Ajustes">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                    </button>
                    <a href="logout.php" class="icon-btn" title="Cerrar sesión" id="btn-logout">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Búsqueda de conversaciones -->
            <div class="sidebar-search">
                <div class="input-wrapper">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input type="text" id="search-conversations" placeholder="Buscar conversación...">
                </div>
            </div>

            <!-- Filtro de conversaciones -->
            <div class="sidebar-filter">
                <button class="filter-btn active" id="filter-all" data-filter="all">Todos</button>
                <button class="filter-btn" id="filter-unknown" data-filter="unknown">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    Desconocidos
                    <span class="filter-badge" id="unknown-badge" style="display:none;">0</span>
                </button>
                <button class="filter-btn" id="filter-favorites" data-filter="favorites">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                    </svg>
                    Favoritos
                </button>
            </div>

            <!-- Lista de conversaciones -->
            <div class="conversation-list" id="conversation-list">
                <div class="empty-state" id="no-conversations">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="48" height="48">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                    <p>No hay conversaciones aún</p>
                    <small>Pulsa el botón + para empezar</small>
                </div>
            </div>
        </aside>

        <!-- ===== MAIN CHAT AREA ===== -->
        <main class="chat-main" id="chat-main">

            <!-- Estado vacío: sin conversación seleccionada -->
            <div class="chat-empty" id="chat-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" width="80" height="80">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    <path d="M8 10h8" stroke-opacity="0.5"/>
                    <path d="M8 14h4" stroke-opacity="0.5"/>
                </svg>
                <h2>Bienvenido a Chat IAW</h2>
                <p>Selecciona una conversación o inicia una nueva</p>
            </div>

            <!-- Cabecera de la conversación activa -->
            <div class="chat-header" id="chat-header" style="display:none;">
                <button class="icon-btn mobile-back" id="btn-back">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                </button>
                <div class="chat-header-info">
                    <div class="chat-header-avatar" id="chat-avatar">U</div>
                    <div>
                        <h3 id="chat-username">Usuario</h3>
                    </div>
                </div>
                <div class="chat-header-actions">
                    <button class="icon-btn" id="btn-show-favorites" title="Ver favoritos">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Banner de solicitud de contacto desconocido -->
            <div class="contact-request-banner" id="contact-request-banner" style="display:none;">
                <div class="request-banner-content">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    <span>Este usuario no está en tus contactos. ¿Quieres permitir la conversación?</span>
                </div>
                <div class="request-banner-actions">
                    <button class="btn btn-sm btn-accept" id="btn-accept-contact">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        Aceptar
                    </button>
                    <button class="btn btn-sm btn-archive" id="btn-archive-contact">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                            <polyline points="21 8 21 21 3 21 3 8"/>
                            <rect x="1" y="3" width="22" height="5"/>
                            <line x1="10" y1="12" x2="14" y2="12"/>
                        </svg>
                        Archivar
                    </button>
                </div>
            </div>

            <!-- Área de mensajes -->
            <div class="chat-messages" id="chat-messages" style="display:none;">
                <div class="messages-wrapper" id="messages-wrapper">
                    <!-- Los mensajes se cargan dinámicamente -->
                </div>
            </div>

            <!-- Formulario de envío -->
            <div class="chat-input" id="chat-input" style="display:none;">
                <form id="message-form" autocomplete="off">
                    <div class="message-input-wrapper">
                        <textarea id="message-text" placeholder="Escribe un mensaje..." rows="1" maxlength="2000"></textarea>
                        <button type="submit" class="btn-send" id="btn-send" title="Enviar mensaje">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="22" y1="2" x2="11" y2="13"/>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- ===== MODAL: Nueva conversación ===== -->
    <div class="modal-overlay" id="modal-new-chat" style="display:none;">
        <div class="modal">
            <div class="modal-header">
                <h3>Nueva Conversación</h3>
                <button class="icon-btn modal-close" id="modal-close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <div class="modal-body">
                <div class="input-wrapper">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input type="text" id="search-users" placeholder="Buscar usuario..." autofocus>
                </div>
                <div class="user-search-results" id="user-search-results">
                    <div class="empty-state">
                        <p>Escribe un nombre de usuario para buscar</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== MODAL: Confirmar borrado ===== -->
    <div class="modal-overlay" id="modal-delete" style="display:none;">
        <div class="modal modal-small">
            <div class="modal-header">
                <h3>Eliminar mensaje</h3>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que quieres eliminar este mensaje? Esta acción no se puede deshacer.</p>
                <div class="modal-actions">
                    <button class="btn btn-secondary" id="delete-cancel">Cancelar</button>
                    <button class="btn btn-danger" id="delete-confirm">Eliminar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== MODAL: Engranaje - Cuenta y Ajustes ===== -->
    <div class="modal-overlay" id="modal-settings" style="display:none;">
        <div class="modal modal-settings">
            <div class="modal-header">
                <h3 id="settings-title">Ajustes</h3>
                <button class="icon-btn modal-close" id="settings-close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <div class="modal-body">
                <!-- Tabs Cuenta / Ajustes -->
                <div class="settings-tabs">
                    <button class="settings-tab active" data-stab="account" id="stab-account">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        Cuenta
                    </button>
                    <button class="settings-tab" data-stab="settings" id="stab-settings">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                        Ajustes
                    </button>
                </div>

                <!-- Panel Cuenta -->
                <div class="settings-panel active" id="panel-account">
                    <div class="settings-section">
                        <h4>Foto de perfil</h4>
                        <div class="avatar-editor">
                            <div class="avatar-preview" id="avatar-preview">
                                <?php if ($avatar): ?>
                                    <img src="uploads/avatars/<?php echo htmlspecialchars($avatar); ?>" alt="Avatar" id="avatar-img">
                                <?php else: ?>
                                    <span id="avatar-letter"><?php echo strtoupper(substr($displayName ?: $username, 0, 1)); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="avatar-actions">
                                <label class="btn btn-secondary btn-sm" for="avatar-upload">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                        <polyline points="17 8 12 3 7 8"/>
                                        <line x1="12" y1="3" x2="12" y2="15"/>
                                    </svg>
                                    Subir foto
                                </label>
                                <input type="file" id="avatar-upload" accept="image/jpeg,image/png,image/gif,image/webp" hidden>
                                <button class="btn btn-secondary btn-sm" id="avatar-remove">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                    </svg>
                                    Quitar
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="settings-section">
                        <h4>Nombre para mostrar</h4>
                        <p class="settings-hint">Este nombre se mostrará a los demás usuarios en lugar de tu nombre de usuario.</p>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                            <input type="text" id="display-name-input" placeholder="<?php echo htmlspecialchars($username); ?>" value="<?php echo htmlspecialchars($displayName); ?>" maxlength="100">
                        </div>
                        <button class="btn btn-primary btn-sm" id="save-display-name" style="margin-top:12px;">Guardar nombre</button>
                    </div>
                </div>

                <!-- Panel Ajustes -->
                <div class="settings-panel" id="panel-settings">
                    <div class="settings-section">
                        <h4>Apariencia</h4>
                        <div class="setting-row">
                            <div class="setting-info">
                                <span class="setting-label">Modo oscuro</span>
                                <span class="setting-desc">Cambia entre el tema claro y oscuro</span>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" id="toggle-dark-mode" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    <div class="settings-section">
                        <h4>Tamaño de letra</h4>
                        <div class="font-size-control">
                            <button class="btn btn-secondary btn-sm" id="font-decrease">A-</button>
                            <span class="font-size-value" id="font-size-value">16px</span>
                            <button class="btn btn-secondary btn-sm" id="font-increase">A+</button>
                        </div>
                    </div>
                    <div class="settings-section">
                        <h4>Privacidad</h4>
                        <div class="setting-row">
                            <div class="setting-info">
                                <span class="setting-label">Confirmación de lectura</span>
                                <span class="setting-desc">Marcar mensajes como leídos al abrir la conversación</span>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" id="toggle-read-receipts" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== TOAST notifications ===== -->
    <div class="toast-container" id="toast-container"></div>

    <!-- Datos del usuario para JS -->
    <script>
        const CURRENT_USER = {
            id: <?php echo $userId; ?>,
            username: "<?php echo htmlspecialchars($username, ENT_QUOTES); ?>",
            display_name: "<?php echo htmlspecialchars($displayName, ENT_QUOTES); ?>",
            avatar: "<?php echo htmlspecialchars($avatar, ENT_QUOTES); ?>"
        };
    </script>
    <script src="js/app.js?v=<?php echo time(); ?>"></script>
</body>
</html>
