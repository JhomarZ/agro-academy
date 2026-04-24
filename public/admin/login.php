<?php
/**
 * admin/login.php
 * Formulario de acceso al panel administrativo.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../core/auth.php';

// Ya autenticado → ir directo al dashboard
if (is_logged_in()) {
    header('Location: ' . ADMIN_URL . '/dashboard.php');
    exit;
}

$error   = '';
$email   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $email    = trim(isset($_POST['email'])    ? $_POST['email']    : '');
    $password = trim(isset($_POST['password']) ? $_POST['password'] : '');

    if ($email === '' || $password === '') {
        $error = 'Completa todos los campos.';
    } else {
        $result = auth_login($email, $password);
        if ($result['ok']) {
            header('Location: ' . ADMIN_URL . '/dashboard.php');
            exit;
        }
        $error = $result['error'];
    }
}

// Flash de logout
$flash = '';
if (!empty($_SESSION['flash'])) {
    $flash = $_SESSION['flash']['msg'];
    unset($_SESSION['flash']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso — Panel Academy</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ── Reset & base ───────────────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --verde-oscuro:   #1a3d2b;
            --verde-medio:    #2d6a4f;
            --verde-claro:    #40916c;
            --verde-suave:    #d8f3dc;
            --tierra:         #8b5e3c;
            --tierra-claro:   #c4956a;
            --crema:          #f8f4ef;
            --gris-texto:     #374151;
            --gris-suave:     #6b7280;
            --gris-borde:     #d1d5db;
            --blanco:         #ffffff;
            --sombra:         0 4px 24px rgba(26, 61, 43, 0.12);
            --sombra-hover:   0 8px 32px rgba(26, 61, 43, 0.20);
            --radio:          12px;
            --radio-sm:       8px;
            --transition:     0.2s ease;
        }

        html, body {
            height: 100%;
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--crema);
            color: var(--gris-texto);
        }

        /* ── Layout ─────────────────────────────────────────────────────── */
        .login-page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        /* Panel izquierdo — decorativo */
        .login-banner {
            background: linear-gradient(160deg, var(--verde-oscuro) 0%, var(--verde-medio) 60%, var(--verde-claro) 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            position: relative;
            overflow: hidden;
        }

        .login-banner::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
        }

        .banner-content { position: relative; z-index: 1; text-align: center; color: var(--blanco); }

        .banner-icon {
            width: 150px; height: 150px;
            background: rgba(255,255,255,0.12);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 1.5rem;
            backdrop-filter: blur(4px);
        }
        .banner-icon img{
            width: 150px;
        }

        .banner-icon svg { width: 40px; height: 40px; fill: var(--blanco); }

        .banner-content h1 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
            line-height: 1.2;
        }

        .banner-content p {
            font-size: 0.95rem;
            opacity: 0.8;
            line-height: 1.6;
            max-width: 280px;
            margin: 0 auto;
        }

        .banner-dots {
            display: flex; gap: 8px; justify-content: center;
            margin-top: 2.5rem;
        }

        .banner-dots span {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: rgba(255,255,255,0.35);
        }

        .banner-dots span:first-child { background: rgba(255,255,255,0.9); width: 24px; border-radius: 4px; }

        /* Panel derecho — formulario */
        .login-form-panel {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem 2rem;
            background: var(--blanco);
        }

        .login-box { width: 100%; max-width: 400px; }

        /* Logo */
        .login-logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 2.5rem;
        }

        .login-logo img {
            height: 48px;
            width: auto;
            object-fit: contain;
        }

        .login-logo-text { line-height: 1.2; }
        .login-logo-text strong { display: block; font-size: 0.95rem; font-weight: 700; color: var(--verde-oscuro); }
        .login-logo-text span   { font-size: 0.75rem; color: var(--gris-suave); }

        /* Encabezado del form */
        .login-heading { margin-bottom: 2rem; }
        .login-heading h2 { font-size: 1.5rem; font-weight: 700; color: var(--verde-oscuro); margin-bottom: 0.3rem; }
        .login-heading p  { font-size: 0.875rem; color: var(--gris-suave); }

        /* Alertas */
        .alert {
            padding: 0.85rem 1rem;
            border-radius: var(--radio-sm);
            font-size: 0.875rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
            line-height: 1.4;
        }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }

        .alert-success {
            background: var(--verde-suave);
            border: 1px solid #b7e4c7;
            color: var(--verde-oscuro);
        }

        .alert svg { width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px; }

        /* Campos */
        .field { margin-bottom: 1.25rem; }

        .field label {
            display: block;
            font-size: 0.825rem;
            font-weight: 600;
            color: var(--gris-texto);
            margin-bottom: 0.4rem;
            letter-spacing: 0.01em;
        }

        .input-wrap { position: relative; }

        .input-wrap svg {
            position: absolute;
            left: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            width: 16px; height: 16px;
            color: var(--gris-suave);
            pointer-events: none;
        }

        .field input {
            width: 100%;
            padding: 0.75rem 0.875rem 0.75rem 2.5rem;
            border: 1.5px solid var(--gris-borde);
            border-radius: var(--radio-sm);
            font-size: 0.9rem;
            font-family: inherit;
            color: var(--gris-texto);
            background: var(--blanco);
            transition: border-color var(--transition), box-shadow var(--transition);
            outline: none;
        }

        .field input:focus {
            border-color: var(--verde-claro);
            box-shadow: 0 0 0 3px rgba(64, 145, 108, 0.12);
        }

        .field input::placeholder { color: #9ca3af; }

        /* Toggle password */
        .btn-toggle-pass {
            position: absolute;
            right: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--gris-suave);
            padding: 0;
            display: flex;
            align-items: center;
        }

        .btn-toggle-pass:hover { color: var(--verde-medio); }
        .btn-toggle-pass svg { width: 16px; height: 16px; }

        /* Botón submit */
        .btn-submit {
            width: 100%;
            padding: 0.875rem;
            background: linear-gradient(135deg, var(--verde-medio), var(--verde-claro));
            color: var(--blanco);
            border: none;
            border-radius: var(--radio-sm);
            font-size: 0.95rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: opacity var(--transition), box-shadow var(--transition), transform var(--transition);
            box-shadow: 0 2px 12px rgba(45, 106, 79, 0.35);
            margin-top: 0.5rem;
            letter-spacing: 0.01em;
        }

        .btn-submit:hover  { opacity: 0.92; box-shadow: 0 4px 18px rgba(45, 106, 79, 0.45); transform: translateY(-1px); }
        .btn-submit:active { transform: translateY(0); opacity: 1; }

        /* Footer del form */
        .login-footer {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.78rem;
            color: var(--gris-suave);
        }

        .login-footer a { color: var(--verde-medio); text-decoration: none; font-weight: 500; }
        .login-footer a:hover { text-decoration: underline; }

        /* ── Responsive ─────────────────────────────────────────────────── */
        @media (max-width: 768px) {
            .login-page { grid-template-columns: 1fr; }
            .login-banner { display: none; }
            .login-form-panel { padding: 2rem 1.25rem; min-height: 100vh; }
        }
    </style>
</head>
<body>

<div class="login-page">

    <!-- Panel decorativo izquierdo -->
    <div class="login-banner">
        <div class="banner-content">
            <div class="banner-icon">
                <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Industria Agroecológica Tocache SAC">
            </div>
            <h1>Panel de<br>Administración</h1>
            <p>Gestión de certificados digitales verificables para cursos agroecológicos.</p>
            <div class="banner-dots">
                <span></span><span></span><span></span>
            </div>
        </div>
    </div>

    <!-- Formulario -->
    <div class="login-form-panel">
        <div class="login-box">

            <!-- Logo -->
            <div class="login-logo">
                <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Industria Agroecológica Tocache SAC">
                <div class="login-logo-text">
                    <strong>Academy</strong>
                    <span>Industria Agroecológica Tocache SAC</span>
                </div>
            </div>

            <div class="login-heading">
                <h2>Bienvenido</h2>
                <p>Ingresa tus credenciales para acceder al panel.</p>
            </div>

            <!-- Mensaje flash (logout) -->
            <?php if ($flash !== ''): ?>
            <div class="alert alert-success" role="alert">
                <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <?php endif; ?>

            <!-- Error -->
            <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert">
                <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <?php endif; ?>

            <!-- Form -->
            <form method="POST" action="" novalidate autocomplete="off">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="email">Correo electrónico</label>
                    <div class="input-wrap">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/><path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/></svg>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="admin@ejemplo.com"
                            required
                            autocomplete="username"
                            autofocus
                        >
                    </div>
                </div>

                <div class="field">
                    <label for="password">Contraseña</label>
                    <div class="input-wrap">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" class="btn-toggle-pass" aria-label="Mostrar contraseña" onclick="togglePassword()">
                            <svg id="ico-show" viewBox="0 0 20 20" fill="currentColor"><path d="M10 12a2 2 0 100-4 2 2 0 000 4z"/><path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"/></svg>
                            <svg id="ico-hide" style="display:none" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3.707 2.293a1 1 0 00-1.414 1.414l14 14a1 1 0 001.414-1.414l-1.473-1.473A10.014 10.014 0 0019.542 10C18.268 5.943 14.478 3 10 3a9.958 9.958 0 00-4.512 1.074l-1.78-1.781zm4.261 4.26l1.514 1.515a2.003 2.003 0 012.45 2.45l1.514 1.514a4 4 0 00-5.478-5.478z" clip-rule="evenodd"/><path d="M12.454 16.697L9.75 13.992a4 4 0 01-3.742-3.741L2.335 6.578A9.98 9.98 0 00.458 10c1.274 4.057 5.064 7 9.542 7 .847 0 1.669-.105 2.454-.303z"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Ingresar al panel</button>
            </form>

            <div class="login-footer">
                &copy; <?= date('Y') ?> AlfilTech &mdash;
                <a href="<?= DOMAIN_PRINCIPAL ?>" target="_blank" rel="noopener">Industria Agroecológica Tocache SAC</a>
            </div>

        </div>
    </div>
</div>

<script>
function togglePassword() {
    const input   = document.getElementById('password');
    const icoShow = document.getElementById('ico-show');
    const icoHide = document.getElementById('ico-hide');
    const visible = input.type === 'text';
    input.type    = visible ? 'password' : 'text';
    icoShow.style.display = visible ? ''     : 'none';
    icoHide.style.display = visible ? 'none' : '';
}
</script>

</body>
</html>
