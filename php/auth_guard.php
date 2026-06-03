<?php
/**
 * auth_guard.php
 * Incluye este archivo al inicio de CUALQUIER página protegida.
 *
 * Uso básico (solo usuarios logueados):
 *   include("auth_guard.php");
 *
 * Uso restringido a admins:
 *   $rol_requerido = 'admin';
 *   include("auth_guard.php");
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$rol_requerido = isset($rol_requerido) ? $rol_requerido : null;

// Si no hay sesión → redirigir al login
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

// Si se requiere un rol específico y el usuario no lo tiene
if ($rol_requerido && $_SESSION['rol'] !== $rol_requerido) {
    header("Location: inicio.html"); // redirige a la vista de cliente
    exit();
}
?>
