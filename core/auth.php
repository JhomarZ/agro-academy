<?php
/**
 * core/auth.php
 * Gestión de sesiones seguras, CSRF y protección de rutas admin.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// ─── Sesión segura ────────────────────────────────────────────────────────────

if (session_status() === PHP_SESSION_NONE) {
    // PHP 5.6: session_set_cookie_params usa argumentos posicionales
    // samesite no está disponible en PHP 5.6
    session_set_cookie_params(
        SESSION_LIFETIME,   // lifetime
        '/',                // path
        '',                 // domain
        IS_HTTPS,           // secure
        true                // httponly
    );
    session_name('ACADEMY_SESS');
    session_start();
}

// ─── Headers de seguridad HTTP ────────────────────────────────────────────────

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; img-src 'self' data:;");
if (IS_HTTPS) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// ─── CSRF ─────────────────────────────────────────────────────────────────────

/**
 * Devuelve el token CSRF de la sesión, generándolo si no existe.
 */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Campo <input hidden> listo para pegar en cualquier formulario POST.
 */
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Valida el token CSRF del POST actual.
 * Termina con HTTP 403 si el token es inválido o está ausente.
 */
function csrf_verify()
{
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Solicitud inválida.');
    }
}

// ─── Sesión / autenticación ───────────────────────────────────────────────────

/**
 * Devuelve true si hay un admin autenticado en la sesión activa.
 */
function is_logged_in()
{
    return !empty($_SESSION['admin_id'])
        && !empty($_SESSION['admin_user'])
        && !empty($_SESSION['login_at']);
}

/**
 * Protege cualquier página del panel.
 * Llámala al inicio de cada archivo en admin/ — redirige a login si no hay sesión.
 */
function require_login()
{
    if (!is_logged_in()) {
        header('Location: ' . ADMIN_URL . '/login.php');
        exit;
    }
}

/**
 * Autentica al admin. Aplica rate limiting contra la tabla login_intentos.
 *
 * @return array
 */
function auth_login($email, $password)
{
    $ip = _get_client_ip();

    // ── 1. Verificar bloqueo activo ───────────────────────────────────────────
    $bloqueo = DB::fetchOne(
        "SELECT bloqueado_hasta, intentos
           FROM login_intentos
          WHERE ip = :ip
          LIMIT 1",
        array(':ip' => $ip)
    );

    if ($bloqueo && $bloqueo['bloqueado_hasta'] !== null) {
        $stmt = DB::query(
            "SELECT bloqueado_hasta > NOW() AS activo FROM login_intentos WHERE ip = :ip",
            array(':ip' => $ip)
        );
        if ((bool)$stmt->fetchColumn()) {
            return array(
                'ok'    => false,
                'error' => 'Acceso bloqueado por ' . LOGIN_BLOQUEO_MINUTOS
                         . ' minutos. Demasiados intentos fallidos.',
            );
        }
    }

    // ── 2. Buscar el admin en la BD ───────────────────────────────────────────
    $admin = DB::fetchOne(
        "SELECT id, nombre, email, password_hash, activo
           FROM admins
          WHERE email = :u
          LIMIT 1",
        array(':u' => $email)
    );

    // Credenciales inválidas o cuenta inactiva → registrar intento fallido
    if (!$admin || !(bool)$admin['activo'] || !password_verify($password, $admin['password_hash'])) {
        // Upsert: incrementa contador; bloquea si alcanza el límite
        DB::query(
            "INSERT INTO login_intentos (ip, email, intentos, updated_at)
                  VALUES (:ip, :email, 1, NOW())
             ON DUPLICATE KEY UPDATE
                  intentos        = intentos + 1,
                  email           = VALUES(email),
                  bloqueado_hasta = IF(intentos + 1 >= :max,
                                      DATE_ADD(NOW(), INTERVAL :min MINUTE),
                                      bloqueado_hasta),
                  updated_at      = NOW()",
            array(
                ':ip'    => $ip,
                ':email' => $email,
                ':max'   => LOGIN_MAX_INTENTOS,
                ':min'   => LOGIN_BLOQUEO_MINUTOS,
            )
        );
        return array('ok' => false, 'error' => 'Usuario o contraseña incorrectos.');
    }

    // ── 3. Login exitoso ──────────────────────────────────────────────────────
    session_regenerate_id(true);

    $_SESSION['admin_id']   = (int)$admin['id'];
    $_SESSION['admin_user'] = $admin['nombre'];
    $_SESSION['login_at']   = time();
    $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32)); // rotar token post-login

    // Limpiar registro de intentos de esta IP
    DB::query(
        "DELETE FROM login_intentos WHERE ip = :ip",
        array(':ip' => $ip)
    );

    return array('ok' => true, 'error' => '');
}

/**
 * Cierra la sesión activa de forma segura:
 * limpia variables, invalida la cookie y destruye la sesión.
 */
function auth_logout()
{
    $_SESSION = array();

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }

    session_regenerate_id(true);
    session_destroy();
}

// ─── Helper interno ───────────────────────────────────────────────────────────

/**
 * IP real del cliente; considera cabeceras de proxy (cPanel/PlanetaHosting).
 */
function _get_client_ip()
{
    foreach (array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR') as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = trim(explode(',', $_SERVER[$key])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return '0.0.0.0';
}
