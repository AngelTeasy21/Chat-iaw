<?php
/**
 * Página de acceso: Login y Registro
 * Si el usuario ya tiene sesión activa, redirige al chat
 */
require_once __DIR__ . '/includes/auth.php';

initSession();
if (isLoggedIn()) {
    header('Location: chat.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Chat IAW - Servicio de mensajería instantánea">
    <title>Chat IAW - Iniciar Sesión</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
                        <rect width="48" height="48" rx="12" fill="url(#logo-gradient)"/>
                        <path d="M14 16C14 14.8954 14.8954 14 16 14H32C33.1046 14 34 14.8954 34 16V28C34 29.1046 33.1046 30 32 30H20L14 34V16Z" fill="white" fill-opacity="0.9"/>
                        <circle cx="20" cy="22" r="2" fill="#6C63FF"/>
                        <circle cx="28" cy="22" r="2" fill="#6C63FF"/>
                        <defs>
                            <linearGradient id="logo-gradient" x1="0" y1="0" x2="48" y2="48">
                                <stop stop-color="#6C63FF"/>
                                <stop offset="1" stop-color="#4ECDC4"/>
                            </linearGradient>
                        </defs>
                    </svg>
                </div>
                <h1>Chat IAW</h1>
                <p class="auth-subtitle">Servicio de mensajería instantánea</p>
            </div>

            <!-- Pestañas Login / Registro -->
            <div class="auth-tabs">
                <button class="auth-tab active" data-tab="login" id="tab-login">Iniciar Sesión</button>
                <button class="auth-tab" data-tab="register" id="tab-register">Crear Cuenta</button>
            </div>

            <!-- Formulario de Login -->
            <form id="login-form" class="auth-form active" autocomplete="off">
                <div class="form-group">
                    <label for="login-username">Usuario</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        <input type="text" id="login-username" name="username" placeholder="Tu nombre de usuario" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="login-password">Contraseña</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <input type="password" id="login-password" name="password" placeholder="Tu contraseña" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" id="login-btn">
                    <span>Entrar</span>
                    <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                </button>
            </form>

            <!-- Formulario de Registro -->
            <form id="register-form" class="auth-form" autocomplete="off">
                <div class="form-group">
                    <label for="register-username">Usuario</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        <input type="text" id="register-username" name="username" placeholder="Solo letras y números" required>
                    </div>
                    <span class="form-hint">Solo letras y números</span>
                </div>
                <div class="form-group">
                    <label for="register-password">Contraseña</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <input type="password" id="register-password" name="password" placeholder="Entre 6 y 30 caracteres" required>
                    </div>
                    <span class="form-hint">Entre 6 y 30 caracteres</span>
                </div>
                <button type="submit" class="btn btn-primary" id="register-btn">
                    <span>Crear Cuenta</span>
                    <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                        <circle cx="8.5" cy="7" r="4"/>
                        <line x1="20" y1="8" x2="20" y2="14"/>
                        <line x1="23" y1="11" x2="17" y2="11"/>
                    </svg>
                </button>
            </form>

            <!-- Zona de errores -->
            <div id="auth-errors" class="error-container" style="display:none;"></div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // ===== Tabs =====
        const tabs = document.querySelectorAll('.auth-tab');
        const loginForm = document.getElementById('login-form');
        const registerForm = document.getElementById('register-form');
        const errorsDiv = document.getElementById('auth-errors');

        tabs.forEach(tab => {
            tab.addEventListener('click', function() {
                tabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                errorsDiv.style.display = 'none';

                if (this.dataset.tab === 'login') {
                    loginForm.classList.add('active');
                    registerForm.classList.remove('active');
                } else {
                    registerForm.classList.add('active');
                    loginForm.classList.remove('active');
                }
            });
        });

        function showErrors(errors) {
            errorsDiv.innerHTML = errors.map(e => 
                '<div class="error-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg><span>' + escapeHtml(e) + '</span></div>'
            ).join('');
            errorsDiv.style.display = 'block';
            errorsDiv.classList.add('shake');
            setTimeout(() => errorsDiv.classList.remove('shake'), 500);
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // ===== Login =====
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('login-btn');
            btn.disabled = true;
            btn.classList.add('loading');

            const formData = new FormData();
            formData.append('action', 'login');
            formData.append('username', document.getElementById('login-username').value);
            formData.append('password', document.getElementById('login-password').value);

            fetch('api/auth.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = 'chat.php';
                    } else {
                        showErrors(data.errors);
                    }
                })
                .catch(() => showErrors(['Error de conexión. Inténtalo de nuevo.']))
                .finally(() => {
                    btn.disabled = false;
                    btn.classList.remove('loading');
                });
        });

        // ===== Register =====
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('register-btn');
            btn.disabled = true;
            btn.classList.add('loading');

            const formData = new FormData();
            formData.append('action', 'register');
            formData.append('username', document.getElementById('register-username').value);
            formData.append('password', document.getElementById('register-password').value);

            fetch('api/auth.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = 'chat.php';
                    } else {
                        showErrors(data.errors);
                    }
                })
                .catch(() => showErrors(['Error de conexión. Inténtalo de nuevo.']))
                .finally(() => {
                    btn.disabled = false;
                    btn.classList.remove('loading');
                });
        });
    });
    </script>
</body>
</html>
