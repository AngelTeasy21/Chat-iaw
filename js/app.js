/**
 * Chat IAW - Lógica del cliente
 * Gestión de conversaciones, mensajes, AJAX polling,
 * ajustes de usuario, read receipts, y perfil
 */

// ===============================================
//  CONSTANTES Y ESTADO
// ===============================================
const POLL_DELAY = 3000;
const API = {
    messages: 'api/messages.php',
    users: 'api/users.php',
    auth: 'api/auth.php',
    profile: 'api/profile.php',
};

let state = {
    currentChat: null,          // { id, username, display_name, avatar }
    lastMessageId: 0,
    pollingInterval: null,
    conversationPollingInterval: null,
    deleteMessageId: null,
    showingFavorites: false,
    filterMode: 'all',          // 'all' | 'favorites' | 'unknown'
    allConversations: [],       // cached conversations from server
};

// Settings (persisted to localStorage)
let settings = {
    darkMode: true,
    fontSize: 16,
    readReceipts: true,
};

// ===============================================
//  DOM CACHE
// ===============================================
const DOM = {};

function cacheDom() {
    // Sidebar
    DOM.sidebar = document.getElementById('sidebar');
    DOM.conversationList = document.getElementById('conversation-list');
    DOM.noConversations = document.getElementById('no-conversations');
    DOM.searchConversations = document.getElementById('search-conversations');
    DOM.btnNewChat = document.getElementById('btn-new-chat');
    DOM.btnSettings = document.getElementById('btn-settings');
    DOM.filterAll = document.getElementById('filter-all');
    DOM.filterUnknown = document.getElementById('filter-unknown');
    DOM.filterFavorites = document.getElementById('filter-favorites');
    DOM.unknownBadge = document.getElementById('unknown-badge');
    DOM.myAvatar = document.getElementById('my-avatar');
    DOM.myDisplayName = document.getElementById('my-display-name');

    // Chat
    DOM.chatMain = document.getElementById('chat-main');
    DOM.chatEmpty = document.getElementById('chat-empty');
    DOM.chatHeader = document.getElementById('chat-header');
    DOM.chatMessages = document.getElementById('chat-messages');
    DOM.chatInput = document.getElementById('chat-input');
    DOM.chatAvatar = document.getElementById('chat-avatar');
    DOM.chatUsername = document.getElementById('chat-username');
    DOM.messagesWrapper = document.getElementById('messages-wrapper');
    DOM.messageForm = document.getElementById('message-form');
    DOM.messageText = document.getElementById('message-text');
    DOM.btnBack = document.getElementById('btn-back');
    DOM.btnShowFavorites = document.getElementById('btn-show-favorites');

    // Contact request banner
    DOM.contactRequestBanner = document.getElementById('contact-request-banner');
    DOM.btnAcceptContact = document.getElementById('btn-accept-contact');
    DOM.btnArchiveContact = document.getElementById('btn-archive-contact');

    // Modal: New Chat
    DOM.modalNewChat = document.getElementById('modal-new-chat');
    DOM.modalClose = document.getElementById('modal-close');
    DOM.searchUsers = document.getElementById('search-users');
    DOM.userSearchResults = document.getElementById('user-search-results');

    // Modal: Delete
    DOM.modalDelete = document.getElementById('modal-delete');
    DOM.deleteCancel = document.getElementById('delete-cancel');
    DOM.deleteConfirm = document.getElementById('delete-confirm');

    // Modal: Settings
    DOM.modalSettings = document.getElementById('modal-settings');
    DOM.settingsClose = document.getElementById('settings-close');
    DOM.stabAccount = document.getElementById('stab-account');
    DOM.stabSettings = document.getElementById('stab-settings');
    DOM.panelAccount = document.getElementById('panel-account');
    DOM.panelSettings = document.getElementById('panel-settings');

    // Account panel
    DOM.avatarPreview = document.getElementById('avatar-preview');
    DOM.avatarUpload = document.getElementById('avatar-upload');
    DOM.avatarRemove = document.getElementById('avatar-remove');
    DOM.displayNameInput = document.getElementById('display-name-input');
    DOM.saveDisplayName = document.getElementById('save-display-name');

    // Settings panel
    DOM.toggleDarkMode = document.getElementById('toggle-dark-mode');
    DOM.toggleReadReceipts = document.getElementById('toggle-read-receipts');
    DOM.fontDecrease = document.getElementById('font-decrease');
    DOM.fontIncrease = document.getElementById('font-increase');
    DOM.fontSizeValue = document.getElementById('font-size-value');

    // Toast
    DOM.toastContainer = document.getElementById('toast-container');
}

// ===============================================
//  HELPERS
// ===============================================
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    const icon = type === 'error'
        ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>'
        : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';
    toast.innerHTML = icon + `<span>${message}</span>`;
    DOM.toastContainer.appendChild(toast);
    setTimeout(() => {
        toast.style.animation = 'toastOut 0.3s ease-out forwards';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function formatTime(dateStr) {
    const d = new Date(dateStr);
    const now = new Date();
    const diff = now - d;
    if (diff < 86400000 && d.getDate() === now.getDate()) {
        return d.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
    }
    if (diff < 604800000) {
        return d.toLocaleDateString('es-ES', { weekday: 'short' });
    }
    return d.toLocaleDateString('es-ES', { day: '2-digit', month: '2-digit' });
}

function formatFullTime(dateStr) {
    const d = new Date(dateStr);
    return d.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function getAvatarHtml(username, displayName, avatarFile, cssClass = 'conversation-avatar') {
    const letter = (displayName || username || '?').charAt(0).toUpperCase();
    if (avatarFile) {
        return `<img class="${cssClass} ${cssClass}-img" src="uploads/avatars/${escapeHtml(avatarFile)}" alt="${escapeHtml(displayName || username)}">`;
    }
    return `<div class="${cssClass}">${letter}</div>`;
}

// Read receipt SVGs
function getReadIndicator(isRead) {
    if (isRead) {
        // Double tick - read (coloured)
        return `<span class="read-indicator read" title="Leído">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <polyline points="1 13 5 17 11 9"/>
                <polyline points="7 13 11 17 20 6"/>
            </svg>
        </span>`;
    }
    // Single tick - sent
    return `<span class="read-indicator sent" title="Enviado">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <polyline points="4 13 9 18 20 6"/>
        </svg>
    </span>`;
}

// ===============================================
//  SETTINGS PERSISTENCE
// ===============================================
function loadSettings() {
    const saved = localStorage.getItem('chatIawSettings');
    if (saved) {
        try { Object.assign(settings, JSON.parse(saved)); } catch (e) { }
    }
    applySettings();
}

function saveSettings() {
    localStorage.setItem('chatIawSettings', JSON.stringify(settings));
}

function applySettings() {
    // Theme
    document.body.classList.toggle('light-mode', !settings.darkMode);
    if (DOM.toggleDarkMode) DOM.toggleDarkMode.checked = settings.darkMode;

    // Font size
    document.documentElement.style.setProperty('--font-size', settings.fontSize + 'px');
    if (DOM.fontSizeValue) DOM.fontSizeValue.textContent = settings.fontSize + 'px';

    // Read receipts
    if (DOM.toggleReadReceipts) DOM.toggleReadReceipts.checked = settings.readReceipts;
}

// ===============================================
//  CONVERSATIONS
// ===============================================
function loadConversations() {
    fetch(`${API.messages}?action=conversations`)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            state.allConversations = data.conversations;
            updateUnknownBadge();
            renderConversations(data.conversations);
        })
        .catch(err => console.error('Error loading conversations:', err));
}

function updateUnknownBadge() {
    const unknownCount = state.allConversations.filter(c => c.contact_status === 'desconocido').length;
    if (DOM.unknownBadge) {
        DOM.unknownBadge.textContent = unknownCount;
        DOM.unknownBadge.style.display = unknownCount > 0 ? 'inline-flex' : 'none';
    }
}

function renderConversations(conversations) {
    const search = DOM.searchConversations.value.toLowerCase().trim();

    // Filter by search text
    let filtered = conversations.filter(c => {
        const name = (c.display_name || c.username || '').toLowerCase();
        const user = (c.username || '').toLowerCase();
        return name.includes(search) || user.includes(search);
    });

    // Filter by tab (filterMode)
    if (state.filterMode === 'all') {
        // Show accepted + those where I initiated (sender auto-accepts)
        filtered = filtered.filter(c => c.contact_status !== 'desconocido' && c.contact_status !== 'archivado');
    } else if (state.filterMode === 'unknown') {
        filtered = filtered.filter(c => c.contact_status === 'desconocido');
    }
    // 'favorites' mode doesn't filter by contact_status

    if (filtered.length === 0) {
        DOM.noConversations.style.display = 'flex';
        const items = DOM.conversationList.querySelectorAll('.conversation-item');
        items.forEach(i => i.style.display = 'none');
        return;
    }

    DOM.noConversations.style.display = 'none';

    // Remove old items
    const oldItems = DOM.conversationList.querySelectorAll('.conversation-item');
    oldItems.forEach(i => i.remove());

    filtered.forEach(conv => {
        const displayName = conv.display_name || conv.username;
        const isActive = state.currentChat && state.currentChat.id === parseInt(conv.id);
        const isUnknown = conv.contact_status === 'desconocido';

        const div = document.createElement('div');
        div.className = `conversation-item${isActive ? ' active' : ''}${isUnknown ? ' unknown-contact' : ''}`;
        div.dataset.userId = conv.id;
        div.dataset.username = conv.username;
        div.dataset.displayName = displayName;
        div.dataset.avatar = conv.avatar || '';
        div.dataset.contactStatus = conv.contact_status || 'desconocido';

        const avatarHtml = getAvatarHtml(conv.username, displayName, conv.avatar);
        const preview = conv.last_message ? escapeHtml(conv.last_message).substring(0, 40) : 'Sin mensajes';
        const time = conv.last_message_time ? formatTime(conv.last_message_time) : '';
        const unread = parseInt(conv.unread_count) || 0;

        div.innerHTML = `
            ${avatarHtml}
            <div class="conversation-info">
                <div class="conversation-name">${escapeHtml(displayName)}</div>
                <div class="conversation-preview">${preview}</div>
            </div>
            <div class="conversation-meta">
                <span class="conversation-time">${time}</span>
                ${unread > 0 ? `<span class="conversation-badge">${unread}</span>` : ''}
            </div>
        `;

        div.addEventListener('click', () => openChat(conv));
        DOM.conversationList.appendChild(div);
    });
}

// ===============================================
//  OPEN / CLOSE CHAT
// ===============================================
function openChat(conv) {
    state.currentChat = {
        id: parseInt(conv.id),
        username: conv.username,
        display_name: conv.display_name || conv.username,
        avatar: conv.avatar || '',
        contact_status: conv.contact_status || 'desconocido',
    };
    state.lastMessageId = 0;
    state.showingFavorites = false;

    // Update header
    const displayName = state.currentChat.display_name;
    DOM.chatUsername.textContent = displayName;

    // Header avatar
    if (state.currentChat.avatar) {
        DOM.chatAvatar.outerHTML = `<img class="chat-header-avatar chat-header-avatar-img" id="chat-avatar" src="uploads/avatars/${escapeHtml(state.currentChat.avatar)}" alt="${escapeHtml(displayName)}">`;
        DOM.chatAvatar = document.getElementById('chat-avatar');
    } else {
        // Reset to letter
        if (DOM.chatAvatar.tagName === 'IMG') {
            const div = document.createElement('div');
            div.className = 'chat-header-avatar';
            div.id = 'chat-avatar';
            div.textContent = displayName.charAt(0).toUpperCase();
            DOM.chatAvatar.replaceWith(div);
            DOM.chatAvatar = document.getElementById('chat-avatar');
        } else {
            DOM.chatAvatar.textContent = displayName.charAt(0).toUpperCase();
        }
    }

    // Show/hide contact request banner
    const isUnknown = state.currentChat.contact_status === 'desconocido';
    DOM.contactRequestBanner.style.display = isUnknown ? 'flex' : 'none';

    // Show chat areas
    DOM.chatEmpty.style.display = 'none';
    DOM.chatHeader.style.display = 'flex';
    DOM.chatMessages.style.display = 'flex';
    DOM.chatInput.style.display = 'block';

    DOM.messagesWrapper.innerHTML = '';
    DOM.messageText.focus();

    // Highlight active conversation
    const items = DOM.conversationList.querySelectorAll('.conversation-item');
    items.forEach(i => i.classList.toggle('active', parseInt(i.dataset.userId) === state.currentChat.id));

    // Mobile: hide sidebar
    DOM.sidebar.classList.add('hidden');

    // Mark read (if enabled)
    if (settings.readReceipts) {
        markAsRead(state.currentChat.id);
    }

    // Load messages & start polling
    loadMessages(true);
    startPolling();
}

function closeChat() {
    state.currentChat = null;
    state.lastMessageId = 0;
    stopPolling();

    DOM.chatEmpty.style.display = 'flex';
    DOM.chatHeader.style.display = 'none';
    DOM.chatMessages.style.display = 'none';
    DOM.chatInput.style.display = 'none';
    DOM.contactRequestBanner.style.display = 'none';

    DOM.sidebar.classList.remove('hidden');

    const items = DOM.conversationList.querySelectorAll('.conversation-item');
    items.forEach(i => i.classList.remove('active'));
}

// ===============================================
//  MESSAGES
// ===============================================
function loadMessages(fullLoad = false) {
    if (!state.currentChat) return;

    const lastId = fullLoad ? 0 : state.lastMessageId;
    const url = `${API.messages}?action=get&user_id=${state.currentChat.id}&last_id=${lastId}`;

    fetch(url)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const msgs = data.messages;
            if (msgs.length === 0) return;

            msgs.forEach(msg => appendMessage(msg));

            const last = msgs[msgs.length - 1];
            state.lastMessageId = parseInt(last.id);

            // Auto-scroll
            DOM.chatMessages.scrollTop = DOM.chatMessages.scrollHeight;

            // Mark as read for received messages (if enabled)
            if (settings.readReceipts && msgs.some(m => !m.is_mine && !parseInt(m.leido))) {
                markAsRead(state.currentChat.id);
            }
        })
        .catch(err => console.error('Error loading messages:', err));
}

function appendMessage(msg) {
    const isMine = msg.is_mine || parseInt(msg.sender_id) === CURRENT_USER.id;
    const isFavorite = msg.is_favorite;
    const isRead = parseInt(msg.leido) === 1;

    const div = document.createElement('div');
    div.className = `message ${isMine ? 'mine' : 'other'}${isFavorite ? ' favorite' : ''}${!isRead && !isMine ? ' unread' : ''}`;
    div.dataset.messageId = msg.id;

    // Sender name for other's messages
    const senderName = msg.sender_display_name || msg.sender_name;

    // Message actions
    const actionsHtml = `
        <div class="message-actions">
            <button class="msg-action-btn${isFavorite ? ' favorite-active' : ''}" onclick="toggleFavorite(${msg.id})" title="Favorito">
                <svg viewBox="0 0 24 24" fill="${isFavorite ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                </svg>
            </button>
            ${isMine ? `
                <button class="msg-action-btn delete-btn" onclick="confirmDelete(${msg.id})" title="Eliminar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    </svg>
                </button>
            ` : ''}
        </div>
    `;

    // Read indicator (only for sent messages)
    const readIndicator = isMine ? getReadIndicator(isRead) : '';

    div.innerHTML = `
        ${actionsHtml}
        ${!isMine ? `<span class="message-sender">${escapeHtml(senderName)}</span>` : ''}
        <div class="message-bubble">${escapeHtml(msg.contenido)}</div>
        <div class="message-time">
            <span>${formatFullTime(msg.created_at)}</span>
            ${readIndicator}
        </div>
    `;

    // If showing favorites only, hide non-favorites
    if (state.showingFavorites && !isFavorite) {
        div.style.display = 'none';
    }

    DOM.messagesWrapper.appendChild(div);
}

function sendMessage() {
    const text = DOM.messageText.value.trim();
    if (!text || !state.currentChat) return;

    const formData = new FormData();
    formData.append('action', 'send');
    formData.append('receiver', state.currentChat.id);
    formData.append('contenido', text);

    DOM.messageText.value = '';
    DOM.messageText.style.height = 'auto';

    fetch(API.messages, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                loadMessages();
                loadConversations();
            } else {
                showToast(data.errors?.[0] || 'Error al enviar', 'error');
            }
        })
        .catch(() => showToast('Error de conexión', 'error'));
}

function markAsRead(userId) {
    const formData = new FormData();
    formData.append('action', 'mark_read');
    formData.append('user_id', userId);

    fetch(API.messages, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(() => loadConversations())
        .catch(err => console.error('Error marking read:', err));
}

// ===============================================
//  FAVORITES & DELETE
// ===============================================
function toggleFavorite(messageId) {
    const formData = new FormData();
    formData.append('action', 'toggle_favorite');
    formData.append('message_id', messageId);

    fetch(API.messages, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const msgEl = document.querySelector(`.message[data-message-id="${messageId}"]`);
                if (msgEl) {
                    msgEl.classList.toggle('favorite', data.is_favorite);
                    const favBtn = msgEl.querySelector('.msg-action-btn');
                    if (favBtn) {
                        favBtn.classList.toggle('favorite-active', data.is_favorite);
                        const svg = favBtn.querySelector('svg');
                        if (svg) svg.setAttribute('fill', data.is_favorite ? 'currentColor' : 'none');
                    }
                }
            }
        });
}

function confirmDelete(messageId) {
    state.deleteMessageId = messageId;
    DOM.modalDelete.style.display = 'flex';
}

function deleteMessage() {
    if (!state.deleteMessageId) return;

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('message_id', state.deleteMessageId);

    fetch(API.messages, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const msgEl = document.querySelector(`.message[data-message-id="${state.deleteMessageId}"]`);
                if (msgEl) msgEl.remove();
                showToast('Mensaje eliminado');
                loadConversations();
            } else {
                showToast('Error al eliminar', 'error');
            }
        })
        .catch(() => showToast('Error de conexión', 'error'))
        .finally(() => {
            DOM.modalDelete.style.display = 'none';
            state.deleteMessageId = null;
        });
}

// ===============================================
//  POLLING
// ===============================================
function pollChat() {
    loadMessages();
    updateReadStatus();
}

function startPolling() {
    stopPolling();
    state.pollingInterval = setInterval(pollChat, POLL_DELAY);
}

function stopPolling() {
    if (state.pollingInterval) {
        clearInterval(state.pollingInterval);
        state.pollingInterval = null;
    }
}

// ===== Update read indicators in real-time =====
function updateReadStatus() {
    if (!state.currentChat) return;

    // Check if there are any unread (sent) indicators visible
    const sentIndicators = DOM.messagesWrapper.querySelectorAll('.read-indicator.sent');
    if (sentIndicators.length === 0) return; // Nothing to update

    fetch(`${API.messages}?action=check_read&user_id=${state.currentChat.id}`)
        .then(r => r.json())
        .then(data => {
            if (!data.success || !data.read_ids) return;

            const readSet = new Set(data.read_ids.map(id => String(id)));

            // Update each message that has been read
            sentIndicators.forEach(indicator => {
                const msgEl = indicator.closest('.message');
                if (!msgEl) return;
                const msgId = msgEl.dataset.messageId;
                if (readSet.has(msgId)) {
                    // Replace single tick with coloured double tick
                    indicator.outerHTML = getReadIndicator(true);
                }
            });
        })
        .catch(() => { }); // Silent fail for status checks
}

// ===============================================
//  USER SEARCH (New Chat Modal)
// ===============================================
function searchUsers(query) {
    if (query.length < 2) {
        DOM.userSearchResults.innerHTML = '<div class="empty-state"><p>Escribe al menos 2 caracteres</p></div>';
        return;
    }

    const url = `${API.users}?action=search&q=${encodeURIComponent(query)}`;
    DOM.userSearchResults.innerHTML = '<div class="empty-state"><p>Buscando...</p></div>';

    fetch(url)
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            if (!data.success) {
                DOM.userSearchResults.innerHTML = '<div class="empty-state"><p>Error en la búsqueda</p></div>';
                return;
            }

            if (!data.users || data.users.length === 0) {
                DOM.userSearchResults.innerHTML = '<div class="empty-state"><p>No se encontraron usuarios</p></div>';
                return;
            }

            DOM.userSearchResults.innerHTML = data.users.map(u => {
                const dn = u.display_name || u.username;
                const avatarHtml = getAvatarHtml(u.username, dn, u.avatar, 'user-result-avatar');
                return `
                    <div class="user-result-item" data-user-id="${u.id}" data-username="${escapeHtml(u.username)}" data-display-name="${escapeHtml(dn)}" data-avatar="${escapeHtml(u.avatar || '')}">
                        ${avatarHtml}
                        <span class="user-result-name">${escapeHtml(dn)}${u.display_name ? ` <small style="color:var(--text-muted)">@${escapeHtml(u.username)}</small>` : ''}</span>
                    </div>
                `;
            }).join('');

            DOM.userSearchResults.querySelectorAll('.user-result-item').forEach(item => {
                item.addEventListener('click', () => {
                    openChat({
                        id: item.dataset.userId,
                        username: item.dataset.username,
                        display_name: item.dataset.displayName,
                        avatar: item.dataset.avatar,
                    });
                    DOM.modalNewChat.style.display = 'none';
                    DOM.searchUsers.value = '';
                });
            });
        })
        .catch(err => {
            DOM.userSearchResults.innerHTML = '<div class="empty-state"><p>Error de conexión al buscar</p></div>';
        });
}

// ===============================================
//  CONTACT MANAGEMENT (Accept / Archive)
// ===============================================
function acceptContact(userId) {
    const formData = new FormData();
    formData.append('action', 'accept_contact');
    formData.append('user_id', userId);

    fetch(API.messages, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('Contacto aceptado');
                DOM.contactRequestBanner.style.display = 'none';
                if (state.currentChat) state.currentChat.contact_status = 'aceptado';
                loadConversations();
            } else {
                showToast(data.errors?.[0] || 'Error', 'error');
            }
        })
        .catch(() => showToast('Error de conexión', 'error'));
}

function archiveContact(userId) {
    const formData = new FormData();
    formData.append('action', 'archive_contact');
    formData.append('user_id', userId);

    fetch(API.messages, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('Contacto archivado');
                DOM.contactRequestBanner.style.display = 'none';
                closeChat();
                loadConversations();
            } else {
                showToast(data.errors?.[0] || 'Error', 'error');
            }
        })
        .catch(() => showToast('Error de conexión', 'error'));
}

// ===============================================
//  SETTINGS PANEL LOGIC
// ===============================================
function openSettings() {
    DOM.modalSettings.style.display = 'flex';
}

function closeSettings() {
    DOM.modalSettings.style.display = 'none';
}

function switchSettingsTab(tab) {
    DOM.stabAccount.classList.toggle('active', tab === 'account');
    DOM.stabSettings.classList.toggle('active', tab === 'settings');
    DOM.panelAccount.classList.toggle('active', tab === 'account');
    DOM.panelSettings.classList.toggle('active', tab === 'settings');
}

// ===== Account: Upload avatar
function uploadAvatar(file) {
    const formData = new FormData();
    formData.append('action', 'upload_avatar');
    formData.append('avatar', file);

    fetch(API.profile, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.info);
                const avatarUrl = data.avatar_url;

                // Update preview
                DOM.avatarPreview.innerHTML = `<img src="${avatarUrl}" alt="Avatar" id="avatar-img">`;

                // Update sidebar avatar
                const parent = DOM.myAvatar.parentNode;
                const newImg = document.createElement('img');
                newImg.className = 'user-avatar user-avatar-img';
                newImg.id = 'my-avatar';
                newImg.src = avatarUrl;
                newImg.alt = 'Avatar';
                DOM.myAvatar.replaceWith(newImg);
                DOM.myAvatar = newImg;

                CURRENT_USER.avatar = data.avatar;
            } else {
                showToast(data.errors?.[0] || 'Error al subir foto', 'error');
            }
        })
        .catch(() => showToast('Error de conexión', 'error'));
}

function removeAvatar() {
    const formData = new FormData();
    formData.append('action', 'remove_avatar');

    fetch(API.profile, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.info);
                const letter = (CURRENT_USER.display_name || CURRENT_USER.username).charAt(0).toUpperCase();

                // Update preview
                DOM.avatarPreview.innerHTML = `<span id="avatar-letter">${letter}</span>`;

                // Update sidebar avatar
                const div = document.createElement('div');
                div.className = 'user-avatar';
                div.id = 'my-avatar';
                div.textContent = letter;
                DOM.myAvatar.replaceWith(div);
                DOM.myAvatar = div;

                CURRENT_USER.avatar = '';
            }
        })
        .catch(() => showToast('Error de conexión', 'error'));
}

// ===== Account: Display name
function saveDisplayName() {
    const name = DOM.displayNameInput.value.trim();
    const formData = new FormData();
    formData.append('action', 'update_display_name');
    formData.append('display_name', name);

    fetch(API.profile, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.info);
                CURRENT_USER.display_name = name;
                DOM.myDisplayName.textContent = name || CURRENT_USER.username;

                // Update avatar letter if no avatar
                if (!CURRENT_USER.avatar) {
                    const letter = (name || CURRENT_USER.username).charAt(0).toUpperCase();
                    if (DOM.myAvatar.tagName !== 'IMG') {
                        DOM.myAvatar.textContent = letter;
                    }
                    const letterEl = document.getElementById('avatar-letter');
                    if (letterEl) letterEl.textContent = letter;
                }
            } else {
                showToast(data.errors?.[0] || 'Error al guardar', 'error');
            }
        })
        .catch(() => showToast('Error de conexión', 'error'));
}

// ===============================================
//  EVENT LISTENERS
// ===============================================
function initEventListeners() {
    // Message form
    DOM.messageForm.addEventListener('submit', (e) => {
        e.preventDefault();
        sendMessage();
    });

    // Textarea auto-resize + Enter to send
    DOM.messageText.addEventListener('input', () => {
        DOM.messageText.style.height = 'auto';
        DOM.messageText.style.height = Math.min(DOM.messageText.scrollHeight, 120) + 'px';
    });
    DOM.messageText.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    // New chat modal
    DOM.btnNewChat.addEventListener('click', () => {
        DOM.modalNewChat.style.display = 'flex';
        DOM.searchUsers.value = '';
        DOM.searchUsers.focus();
        DOM.userSearchResults.innerHTML = '<div class="empty-state"><p>Escribe un nombre de usuario para buscar</p></div>';
    });
    DOM.modalClose.addEventListener('click', () => {
        DOM.modalNewChat.style.display = 'none';
    });
    DOM.searchUsers.addEventListener('input', () => searchUsers(DOM.searchUsers.value.trim()));

    // Delete modal
    DOM.deleteCancel.addEventListener('click', () => {
        DOM.modalDelete.style.display = 'none';
        state.deleteMessageId = null;
    });
    DOM.deleteConfirm.addEventListener('click', deleteMessage);

    // Mobile back
    DOM.btnBack.addEventListener('click', closeChat);

    // Search conversations
    DOM.searchConversations.addEventListener('input', loadConversations);

    // Filters
    const setFilter = (mode) => {
        state.filterMode = mode;
        DOM.filterAll.classList.toggle('active', mode === 'all');
        DOM.filterUnknown.classList.toggle('active', mode === 'unknown');
        DOM.filterFavorites.classList.toggle('active', mode === 'favorites');
        renderConversations(state.allConversations);
    };
    DOM.filterAll.addEventListener('click', () => setFilter('all'));
    DOM.filterUnknown.addEventListener('click', () => setFilter('unknown'));
    DOM.filterFavorites.addEventListener('click', () => setFilter('favorites'));

    // Contact request banner buttons
    DOM.btnAcceptContact.addEventListener('click', () => {
        if (state.currentChat) acceptContact(state.currentChat.id);
    });
    DOM.btnArchiveContact.addEventListener('click', () => {
        if (state.currentChat) archiveContact(state.currentChat.id);
    });

    // Show favorites in chat
    DOM.btnShowFavorites.addEventListener('click', () => {
        state.showingFavorites = !state.showingFavorites;
        DOM.btnShowFavorites.classList.toggle('active', state.showingFavorites);

        const msgs = DOM.messagesWrapper.querySelectorAll('.message');
        msgs.forEach(m => {
            if (state.showingFavorites) {
                m.style.display = m.classList.contains('favorite') ? '' : 'none';
            } else {
                m.style.display = '';
            }
        });
    });

    // Close modals on overlay click
    [DOM.modalNewChat, DOM.modalDelete, DOM.modalSettings].forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.style.display = 'none';
        });
    });

    // ===== Settings gear =====
    DOM.btnSettings.addEventListener('click', openSettings);
    DOM.settingsClose.addEventListener('click', closeSettings);

    // Settings tabs
    DOM.stabAccount.addEventListener('click', () => switchSettingsTab('account'));
    DOM.stabSettings.addEventListener('click', () => switchSettingsTab('settings'));

    // Avatar upload
    DOM.avatarUpload.addEventListener('change', (e) => {
        if (e.target.files[0]) uploadAvatar(e.target.files[0]);
    });
    DOM.avatarRemove.addEventListener('click', removeAvatar);

    // Display name
    DOM.saveDisplayName.addEventListener('click', saveDisplayName);

    // Dark mode toggle
    DOM.toggleDarkMode.addEventListener('change', () => {
        settings.darkMode = DOM.toggleDarkMode.checked;
        applySettings();
        saveSettings();
    });

    // Read receipts toggle
    DOM.toggleReadReceipts.addEventListener('change', () => {
        settings.readReceipts = DOM.toggleReadReceipts.checked;
        saveSettings();
    });

    // Font size
    DOM.fontDecrease.addEventListener('click', () => {
        if (settings.fontSize > 12) {
            settings.fontSize -= 2;
            applySettings();
            saveSettings();
        }
    });
    DOM.fontIncrease.addEventListener('click', () => {
        if (settings.fontSize < 24) {
            settings.fontSize += 2;
            applySettings();
            saveSettings();
        }
    });
}

// ===============================================
//  INIT
// ===============================================
document.addEventListener('DOMContentLoaded', () => {
    cacheDom();
    loadSettings();
    initEventListeners();
    loadConversations();

    // Poll conversations periodically
    state.conversationPollingInterval = setInterval(loadConversations, 10000);
});
