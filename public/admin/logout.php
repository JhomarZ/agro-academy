<?php
/**
 * admin/logout.php
 * Cierre de sesión seguro.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../core/auth.php';

// Solo procesar si hay sesión activa
if (is_logged_in()) {
    auth_logout();
}

// Re-iniciar sesión mínima para poder guardar el flash
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION['flash'] = [
    'msg'  => 'Sesión cerrada correctamente.',
    'tipo' => 'success',
];

header('Location: ' . ADMIN_URL . '/login.php');
exit;
