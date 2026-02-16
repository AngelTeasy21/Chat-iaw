<?php
/**
 * Cierra la sesión del usuario y redirige al login
 */
require_once __DIR__ . '/includes/auth.php';
logoutUser();
header('Location: index.php');
exit;
