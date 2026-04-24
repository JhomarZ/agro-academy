<?php
/**
 * core/config.example.php
 * Plantilla de configuración. Copiar como core/config.php y completar los valores.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

// ─── Detección de entorno ─────────────────────────────────────────────────────

$_is_local = in_array(isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : '', ['localhost', '127.0.0.1', '::1']);

define('ENV',      $_is_local ? 'development' : 'production');
define('IS_HTTPS', !$_is_local);

// ─── Base de datos ────────────────────────────────────────────────────────────

define('DB_HOST',    $_is_local ? '201.148.104.226' : 'localhost');
define('DB_NAME',    'industr2__academy');
define('DB_USER',    'industr2_academy_usr');
define('DB_PASS',    'TU_PASSWORD_AQUI');         // <── reemplazar con la contraseña real
define('DB_CHARSET', 'utf8mb4');

// ─── Dominio y URLs base ──────────────────────────────────────────────────────

define('DOMAIN_PRINCIPAL', 'https://industriaagroecologica.pe');
define('DOMAIN_ACADEMY',   'https://academy.industriaagroecologica.pe');

define('BASE_URL',   $_is_local ? 'http://localhost/academy-agro/public'       : DOMAIN_ACADEMY);
define('ADMIN_URL',  $_is_local ? 'http://localhost/academy-agro/public/admin' : DOMAIN_ACADEMY . '/admin');
define('VERIFY_URL', BASE_URL . '/verify');

// ─── Rutas del sistema de archivos ───────────────────────────────────────────

define('ROOT_PATH',   dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('ADMIN_PATH',  PUBLIC_PATH . '/admin');
define('CORE_PATH',   ROOT_PATH . '/core');
define('ASSETS_PATH', PUBLIC_PATH . '/assets');
define('CERT_IMG_PATH', PUBLIC_PATH . '/assets/img/certificados');
define('CERT_GEN_PATH', PUBLIC_PATH . '/assets/img/generados');

// ─── Sesiones ─────────────────────────────────────────────────────────────────

define('SESSION_LIFETIME', 7200); // segundos (2 horas)

// ─── Rate limiting de login ───────────────────────────────────────────────────

define('LOGIN_MAX_INTENTOS',    5);
define('LOGIN_BLOQUEO_MINUTOS', 15);

// ─── Zona horaria ─────────────────────────────────────────────────────────────

date_default_timezone_set('America/Lima');

// ─── Reporte de errores ───────────────────────────────────────────────────────

if (ENV === 'development') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(0);
}
