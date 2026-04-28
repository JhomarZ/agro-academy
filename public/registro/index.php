<?php
/**
 * public/registro/index.php
 * Autoregistro público de participantes en una edición de curso.
 * URL: academy.industriaagroecologica.pe/registro/?edicion_id=X
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../core/config.php';
require_once __DIR__ . '/../../core/db.php';

// ─── Sesión (solo para CSRF — nombre propio para no colisionar con admin) ─────
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(0, '/', '', IS_HTTPS, true);
    session_name('ACADEMY_REG');
    session_start();
}

// ─── Headers de seguridad ─────────────────────────────────────────────────────
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'unsafe-inline'; img-src 'self' data:;");

// ─── CSRF (sin auth.php — página pública) ────────────────────────────────────

function reg_csrf_token()
{
    if (empty($_SESSION['reg_csrf'])) {
        $_SESSION['reg_csrf'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
    return $_SESSION['reg_csrf'];
}

function reg_csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(reg_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function reg_csrf_verify()
{
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!hash_equals(reg_csrf_token(), $token)) {
        http_response_code(403);
        exit('Solicitud inválida.');
    }
}

// ─── Leer edicion_id (GET o POST) ────────────────────────────────────────────

$raw_eid    = isset($_POST['edicion_id']) ? $_POST['edicion_id']
            : (isset($_GET['edicion_id'])  ? $_GET['edicion_id'] : 0);
$edicion_id = filter_var($raw_eid, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
$edicion_id = $edicion_id ? (int)$edicion_id : 0;

// ─── Cargar edición ───────────────────────────────────────────────────────────

$edicion = null;
if ($edicion_id) {
    $edicion = DB::fetchOne(
        "SELECT e.id, e.nombre_edicion, e.fecha_inicio, e.fecha_fin,
                e.total_horas, e.instructor, e.activo,
                c.nombre AS curso_nombre
           FROM ediciones e
           JOIN cursos c ON c.id = e.curso_id
          WHERE e.id = :id
          LIMIT 1",
        array(':id' => $edicion_id)
    );
}

// ─── Estado del formulario ────────────────────────────────────────────────────

$errors          = array();
$success         = '';
$already_enrolled = false;
$input = array(
    'nombre_completo'  => '',
    'dni'              => '',
    'profesion'        => '',
    'empresa'          => '',
    'fecha_nacimiento' => '',
    'direccion'        => '',
    'email'            => '',
    'telefono'         => '',
);

// ─── POST: procesar registro ──────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    reg_csrf_verify();

    foreach ($input as $k => $dummy) {
        $input[$k] = trim(isset($_POST[$k]) ? $_POST[$k] : '');
    }

    // — Validación —
    if ($input['nombre_completo'] === '') {
        $errors['nombre_completo'] = 'El nombre completo es obligatorio.';
    } elseif (mb_strlen($input['nombre_completo']) > 200) {
        $errors['nombre_completo'] = 'Máximo 200 caracteres.';
    }

    if ($input['dni'] === '') {
        $errors['dni'] = 'El DNI es obligatorio.';
    } elseif (!preg_match('/^[A-Za-z0-9]{6,20}$/', $input['dni'])) {
        $errors['dni'] = 'El DNI debe tener entre 6 y 20 caracteres alfanuméricos.';
    }

    if ($input['email'] !== '') {
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'El correo electrónico no es válido.';
        } elseif (mb_strlen($input['email']) > 100) {
            $errors['email'] = 'Máximo 100 caracteres.';
        }
    }

    if ($input['fecha_nacimiento'] !== '' && !strtotime($input['fecha_nacimiento'])) {
        $errors['fecha_nacimiento'] = 'Fecha de nacimiento inválida.';
    }

    if ($input['profesion'] !== '' && mb_strlen($input['profesion']) > 150) {
        $errors['profesion'] = 'Máximo 150 caracteres.';
    }

    if ($input['empresa'] !== '' && mb_strlen($input['empresa']) > 150) {
        $errors['empresa'] = 'Máximo 150 caracteres.';
    }

    if ($input['telefono'] !== '' && mb_strlen($input['telefono']) > 20) {
        $errors['telefono'] = 'Máximo 20 caracteres.';
    }

    if (!$edicion) {
        $errors['general'] = 'La edición seleccionada no existe o no está disponible.';
    } elseif (!(int)$edicion['activo']) {
        $errors['general'] = 'Esta edición ya no está disponible para inscripción.';
    }

    // — Procesar —
    if (empty($errors)) {
        $dni_upper = strtoupper($input['dni']);

        // Upsert participante
        $existente = DB::fetchOne(
            "SELECT id FROM participantes WHERE dni = :dni LIMIT 1",
            array(':dni' => $dni_upper)
        );

        if ($existente) {
            DB::query(
                "UPDATE participantes
                    SET nombre_completo  = :nombre,
                        profesion        = :profesion,
                        empresa          = :empresa,
                        fecha_nacimiento = :fnac,
                        direccion        = :dir,
                        email            = :email,
                        telefono         = :tel
                  WHERE dni = :dni",
                array(
                    ':nombre'    => $input['nombre_completo'],
                    ':profesion' => $input['profesion']        !== '' ? $input['profesion']        : null,
                    ':empresa'   => $input['empresa']          !== '' ? $input['empresa']          : null,
                    ':fnac'      => $input['fecha_nacimiento'] !== '' ? $input['fecha_nacimiento'] : null,
                    ':dir'       => $input['direccion']        !== '' ? $input['direccion']        : null,
                    ':email'     => $input['email']            !== '' ? $input['email']            : null,
                    ':tel'       => $input['telefono']         !== '' ? $input['telefono']         : null,
                    ':dni'       => $dni_upper,
                )
            );
            $participante_id = (int)$existente['id'];
        } else {
            DB::query(
                "INSERT INTO participantes
                    (nombre_completo, dni, profesion, empresa, fecha_nacimiento, direccion, email, telefono)
                 VALUES
                    (:nombre, :dni, :profesion, :empresa, :fnac, :dir, :email, :tel)",
                array(
                    ':nombre'    => $input['nombre_completo'],
                    ':dni'       => $dni_upper,
                    ':profesion' => $input['profesion']        !== '' ? $input['profesion']        : null,
                    ':empresa'   => $input['empresa']          !== '' ? $input['empresa']          : null,
                    ':fnac'      => $input['fecha_nacimiento'] !== '' ? $input['fecha_nacimiento'] : null,
                    ':dir'       => $input['direccion']        !== '' ? $input['direccion']        : null,
                    ':email'     => $input['email']            !== '' ? $input['email']            : null,
                    ':tel'       => $input['telefono']         !== '' ? $input['telefono']         : null,
                )
            );
            $participante_id = (int)DB::lastInsertId();
        }

        // Verificar matrícula
        $mat = DB::fetchOne(
            "SELECT id FROM matriculas WHERE edicion_id = :eid AND participante_id = :pid LIMIT 1",
            array(':eid' => (int)$edicion['id'], ':pid' => $participante_id)
        );

        if ($mat) {
            $already_enrolled = true;
        } else {
            DB::query(
                "INSERT INTO matriculas (edicion_id, participante_id, estado) VALUES (:eid, :pid, 'en_curso')",
                array(':eid' => (int)$edicion['id'], ':pid' => $participante_id)
            );
            $success = true;
        }
    }
}

// ─── Helpers de presentación ──────────────────────────────────────────────────

function fmt_fecha_reg($fecha)
{
    if (!$fecha) return '';
    $meses = array(
        1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun',
        'jul', 'ago', 'sep', 'oct', 'nov', 'dic',
    );
    $ts = strtotime($fecha);
    return date('d', $ts) . ' ' . $meses[(int)date('n', $ts)] . '. ' . date('Y', $ts);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscripción<?= $edicion ? ' — ' . htmlspecialchars($edicion['curso_nombre'], ENT_QUOTES, 'UTF-8') : '' ?> — Academy IAP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --verde-oscuro: #1a3d2b;
            --verde-medio:  #2d6a4f;
            --verde-claro:  #40916c;
            --verde-suave:  #d8f3dc;
            --tierra:       #8b5e3c;
            --fondo:        #f3f4f6;
            --blanco:       #ffffff;
            --gris-texto:   #374151;
            --gris-medio:   #6b7280;
            --gris-borde:   #e5e7eb;
            --radio:        12px;
            --radio-sm:     8px;
            --sombra:       0 2px 12px rgba(0,0,0,.08);
            --transition:   .18s ease;
        }
        html, body {
            min-height: 100%;
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--fondo);
            color: var(--gris-texto);
            font-size: 15px;
        }
        a { color: inherit; text-decoration: none; }

        /* ── Header ── */
        .site-header {
            background: var(--verde-oscuro);
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .site-header img {
            height: 44px;
            width: auto;
            object-fit: contain;
            opacity: .92;
        }
        .site-header-text strong {
            display: block;
            color: #fff;
            font-size: .9rem;
            font-weight: 700;
            line-height: 1.3;
        }
        .site-header-text span {
            color: rgba(255,255,255,.55);
            font-size: .75rem;
        }

        /* ── Wrapper ── */
        .page-wrap {
            max-width: 680px;
            margin: 2rem auto 3rem;
            padding: 0 1rem;
        }

        /* ── Banner de edición ── */
        .edicion-banner {
            background: var(--verde-oscuro);
            border-radius: var(--radio);
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            color: #fff;
        }
        .edicion-banner .curso-nombre {
            font-size: 1.15rem;
            font-weight: 700;
            line-height: 1.3;
            margin-bottom: .3rem;
        }
        .edicion-banner .edicion-nombre {
            font-size: .9rem;
            color: rgba(255,255,255,.75);
            margin-bottom: .75rem;
        }
        .edicion-meta {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem .9rem;
        }
        .edicion-meta-item {
            display: flex;
            align-items: center;
            gap: .35rem;
            font-size: .78rem;
            color: rgba(255,255,255,.8);
            background: rgba(255,255,255,.1);
            padding: .25rem .65rem;
            border-radius: 999px;
        }
        .edicion-meta-item svg { width: 13px; height: 13px; flex-shrink: 0; }

        /* ── Tarjeta del formulario ── */
        .form-card {
            background: var(--blanco);
            border-radius: var(--radio);
            border: 1px solid var(--gris-borde);
            box-shadow: var(--sombra);
            padding: 2rem;
        }
        .form-card-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--verde-oscuro);
            margin-bottom: .25rem;
        }
        .form-card-subtitle {
            font-size: .83rem;
            color: var(--gris-medio);
            margin-bottom: 1.5rem;
        }
        .form-section-title {
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--verde-medio);
            margin-bottom: .875rem;
            padding-bottom: .5rem;
            border-bottom: 1px solid var(--gris-borde);
        }

        /* ── DNI row con estado ── */
        .dni-row {
            display: flex;
            align-items: flex-end;
            gap: .75rem;
            margin-bottom: 1.1rem;
        }
        .dni-row .field { flex: 1; margin-bottom: 0; }
        .dni-status {
            flex-shrink: 0;
            font-size: .75rem;
            font-weight: 600;
            padding: .65rem .75rem;
            border-radius: var(--radio-sm);
            white-space: nowrap;
            display: none;
        }
        .dni-status.found    { background: var(--verde-suave); color: var(--verde-medio); display: inline-flex; align-items: center; gap: .35rem; }
        .dni-status.not-found{ background: #f3f4f6; color: var(--gris-medio); display: inline-flex; align-items: center; gap: .35rem; }
        .dni-status.loading  { background: #f3f4f6; color: var(--gris-medio); display: inline-flex; align-items: center; gap: .35rem; }
        .dni-status svg { width: 13px; height: 13px; flex-shrink: 0; }

        /* ── Grid ── */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem 1.25rem;
            margin-bottom: 1.35rem;
        }
        .form-grid .full { grid-column: 1 / -1; }

        /* ── Campos ── */
        .field {
            display: flex;
            flex-direction: column;
            gap: .3rem;
            margin-bottom: 0;
        }
        .field label {
            font-size: .8rem;
            font-weight: 600;
            color: var(--gris-texto);
        }
        .opt { font-weight: 400; color: var(--gris-medio); font-size: .73rem; }
        .field input {
            padding: .65rem .875rem;
            border: 1.5px solid var(--gris-borde);
            border-radius: var(--radio-sm);
            font-size: .9rem;
            font-family: inherit;
            color: var(--gris-texto);
            background: var(--blanco);
            outline: none;
            transition: border-color var(--transition), box-shadow var(--transition);
        }
        .field input:focus {
            border-color: var(--verde-claro);
            box-shadow: 0 0 0 3px rgba(64,145,108,.12);
        }
        .field.has-error input { border-color: #f87171; }
        .error-msg { font-size: .75rem; color: #dc2626; }

        /* ── Acciones ── */
        .form-actions {
            padding-top: 1.35rem;
            border-top: 1px solid var(--gris-borde);
        }
        .btn-submit {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            padding: .8rem 1.5rem;
            background: linear-gradient(135deg, var(--verde-medio), var(--verde-claro));
            color: #fff;
            border: none;
            border-radius: var(--radio-sm);
            font-size: .95rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: opacity var(--transition), transform var(--transition);
            box-shadow: 0 2px 10px rgba(45,106,79,.3);
        }
        .btn-submit:hover { opacity: .92; transform: translateY(-1px); }
        .btn-submit svg { width: 17px; height: 17px; }

        /* ── Alerts ── */
        .alert {
            display: flex;
            align-items: flex-start;
            gap: .75rem;
            padding: 1rem 1.25rem;
            border-radius: var(--radio-sm);
            font-size: .9rem;
            margin-bottom: 1.25rem;
        }
        .alert svg { width: 20px; height: 20px; flex-shrink: 0; margin-top: .05rem; }
        .alert-error   { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
        .alert-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }

        /* ── Pantalla de éxito ── */
        .success-wrap {
            background: var(--blanco);
            border-radius: var(--radio);
            border: 1px solid var(--gris-borde);
            box-shadow: var(--sombra);
            padding: 2.5rem 2rem;
            text-align: center;
        }
        .success-icon {
            width: 70px;
            height: 70px;
            background: var(--verde-suave);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.25rem;
        }
        .success-icon svg { width: 38px; height: 38px; color: var(--verde-medio); }
        .success-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--verde-oscuro);
            margin-bottom: .5rem;
        }
        .success-body {
            font-size: .9rem;
            color: var(--gris-medio);
            line-height: 1.6;
            max-width: 420px;
            margin: 0 auto 1.5rem;
        }
        .success-body strong { color: var(--gris-texto); }
        .success-badge {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            background: var(--verde-suave);
            color: var(--verde-medio);
            font-size: .82rem;
            font-weight: 600;
            padding: .5rem 1rem;
            border-radius: 999px;
            margin-bottom: 1.5rem;
        }
        .success-badge svg { width: 15px; height: 15px; }
        .already-wrap {
            background: var(--blanco);
            border-radius: var(--radio);
            border: 1px solid var(--gris-borde);
            box-shadow: var(--sombra);
            padding: 2.5rem 2rem;
            text-align: center;
        }
        .already-icon {
            width: 70px;
            height: 70px;
            background: #eff6ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.25rem;
        }
        .already-icon svg { width: 38px; height: 38px; color: #1d4ed8; }
        .already-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #1d4ed8;
            margin-bottom: .5rem;
        }
        .already-body {
            font-size: .9rem;
            color: var(--gris-medio);
            line-height: 1.6;
        }

        /* ── Estado sin edicion ── */
        .no-edicion {
            background: var(--blanco);
            border-radius: var(--radio);
            border: 1px solid var(--gris-borde);
            box-shadow: var(--sombra);
            padding: 3rem 2rem;
            text-align: center;
        }
        .no-edicion svg { width: 48px; height: 48px; color: var(--gris-medio); margin-bottom: 1rem; }
        .no-edicion h2 { font-size: 1.1rem; font-weight: 700; color: var(--gris-texto); margin-bottom: .5rem; }
        .no-edicion p  { font-size: .88rem; color: var(--gris-medio); }

        /* ── Footer ── */
        .site-footer {
            text-align: center;
            padding: 1.5rem 1rem 2rem;
            font-size: .78rem;
            color: var(--gris-medio);
        }
        .site-footer a { color: var(--verde-claro); }

        /* ── Responsive ── */
        @media (max-width: 540px) {
            .form-grid { grid-template-columns: 1fr; }
            .form-card { padding: 1.25rem; }
            .success-wrap, .already-wrap { padding: 1.75rem 1.25rem; }
            .edicion-banner { padding: 1rem 1.15rem; }
            .dni-row { flex-direction: column; align-items: stretch; }
            .dni-status { align-self: flex-start; }
        }
    </style>
</head>
<body>

<!-- ── Header ─────────────────────────────────────────────────────────────── -->
<header class="site-header">
    <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Academia IAP">
    <div class="site-header-text">
        <strong>Industria Agroecológica Tocache SAC</strong>
        <span>Portal de inscripción</span>
    </div>
</header>

<!-- ── Contenido ──────────────────────────────────────────────────────────── -->
<div class="page-wrap">

<?php if ($success): ?>
    <!-- Pantalla de éxito -->
    <div class="success-wrap">
        <div class="success-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="M22 11.08V12a10 10 0 11-5.93-9.14"/>
                <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
        </div>
        <h1 class="success-title">¡Inscripción confirmada!</h1>
        <p class="success-body">
            <strong><?= htmlspecialchars($input['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></strong>,
            tu registro fue completado exitosamente.
        </p>
        <?php if ($edicion): ?>
        <div class="success-badge">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="8" r="6"/>
                <path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/>
            </svg>
            <?= htmlspecialchars($edicion['curso_nombre'], ENT_QUOTES, 'UTF-8') ?>
            &mdash;
            <?= htmlspecialchars($edicion['nombre_edicion'], ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endif; ?>
        <p class="success-body">
            Fuiste matriculado en el curso. El personal del programa se pondrá en contacto contigo con los detalles.
        </p>
    </div>

<?php elseif ($already_enrolled): ?>
    <!-- Ya matriculado -->
    <div class="already-wrap">
        <div class="already-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <polyline points="16 11 18 13 22 9"/>
            </svg>
        </div>
        <h1 class="already-title">Ya estás registrado en este curso</h1>
        <p class="already-body">
            <?php if ($edicion): ?>
            Tu matrícula en <strong><?= htmlspecialchars($edicion['curso_nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
            &mdash; <?= htmlspecialchars($edicion['nombre_edicion'], ENT_QUOTES, 'UTF-8') ?> ya existe.
            <br>No es necesario volver a registrarte.
            <?php else: ?>
            Ya tienes una matrícula activa en esta edición.
            <?php endif; ?>
        </p>
    </div>

<?php elseif (!$edicion && !isset($errors['general'])): ?>
    <!-- Sin edicion_id válido -->
    <div class="no-edicion">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="8" x2="12" y2="12"/>
            <line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <h2>Enlace de inscripción inválido</h2>
        <p>Por favor usa el enlace proporcionado por el organizador del curso.</p>
    </div>

<?php else: ?>
    <!-- Formulario -->

    <?php if (isset($errors['general'])): ?>
    <div class="alert alert-error">
        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
        <?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <?php if ($edicion): ?>
    <!-- Banner de la edición -->
    <div class="edicion-banner">
        <div class="curso-nombre"><?= htmlspecialchars($edicion['curso_nombre'], ENT_QUOTES, 'UTF-8') ?></div>
        <div class="edicion-nombre"><?= htmlspecialchars($edicion['nombre_edicion'], ENT_QUOTES, 'UTF-8') ?></div>
        <div class="edicion-meta">
            <?php if ($edicion['fecha_inicio'] && $edicion['fecha_fin']): ?>
            <div class="edicion-meta-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
                <?= fmt_fecha_reg($edicion['fecha_inicio']) ?> &mdash; <?= fmt_fecha_reg($edicion['fecha_fin']) ?>
            </div>
            <?php endif; ?>
            <?php if ($edicion['total_horas']): ?>
            <div class="edicion-meta-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
                <?= (int)$edicion['total_horas'] ?> horas
            </div>
            <?php endif; ?>
            <?php if ($edicion['instructor']): ?>
            <div class="edicion-meta-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                <?= htmlspecialchars($edicion['instructor'], ENT_QUOTES, 'UTF-8') ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Tarjeta del formulario -->
    <div class="form-card">
        <h1 class="form-card-title">Formulario de inscripción</h1>
        <p class="form-card-subtitle">Completa tus datos para matricularte en el curso. Los campos marcados con <span style="color:#dc2626">*</span> son obligatorios.</p>

        <?php if (!empty($errors) && !isset($errors['general'])): ?>
        <div class="alert alert-error" style="margin-bottom:1.25rem">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
            Por favor corrige los errores indicados.
        </div>
        <?php endif; ?>

        <form method="POST" action="" novalidate data-submit-once="true">
            <?= reg_csrf_field() ?>
            <input type="hidden" name="edicion_id" value="<?= (int)$edicion_id ?>">

            <p class="form-section-title">Identificación</p>

            <!-- DNI con autocomplete -->
            <div class="dni-row">
                <div class="field <?= isset($errors['dni']) ? 'has-error' : '' ?>">
                    <label for="dni">DNI / Documento <span style="color:#dc2626">*</span></label>
                    <input type="text" id="dni" name="dni" autocomplete="off"
                           value="<?= htmlspecialchars($input['dni'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="20" placeholder="Ej. 45678901"
                           style="text-transform:uppercase">
                    <?php if (isset($errors['dni'])): ?>
                    <span class="error-msg"><?= htmlspecialchars($errors['dni'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
                <div id="dni-status" class="dni-status"></div>
            </div>

            <p class="form-section-title">Datos personales</p>
            <div class="form-grid">

                <div class="field full <?= isset($errors['nombre_completo']) ? 'has-error' : '' ?>">
                    <label for="nombre_completo">Nombre completo <span style="color:#dc2626">*</span></label>
                    <input type="text" id="nombre_completo" name="nombre_completo"
                           value="<?= htmlspecialchars($input['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="200" placeholder="Ej. María Fernanda Quispe Huanca">
                    <?php if (isset($errors['nombre_completo'])): ?>
                    <span class="error-msg"><?= htmlspecialchars($errors['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['profesion']) ? 'has-error' : '' ?>">
                    <label for="profesion">Profesión / Ocupación <span class="opt">(opcional)</span></label>
                    <input type="text" id="profesion" name="profesion"
                           value="<?= htmlspecialchars($input['profesion'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="150" placeholder="Ej. Ingeniero Agrónomo">
                    <?php if (isset($errors['profesion'])): ?>
                    <span class="error-msg"><?= htmlspecialchars($errors['profesion'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['empresa']) ? 'has-error' : '' ?>">
                    <label for="empresa">Empresa / Institución <span class="opt">(opcional)</span></label>
                    <input type="text" id="empresa" name="empresa"
                           value="<?= htmlspecialchars($input['empresa'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="150" placeholder="Ej. Ministerio de Agricultura">
                    <?php if (isset($errors['empresa'])): ?>
                    <span class="error-msg"><?= htmlspecialchars($errors['empresa'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['fecha_nacimiento']) ? 'has-error' : '' ?>">
                    <label for="fecha_nacimiento">Fecha de nacimiento <span class="opt">(opcional)</span></label>
                    <input type="date" id="fecha_nacimiento" name="fecha_nacimiento"
                           value="<?= htmlspecialchars($input['fecha_nacimiento'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($errors['fecha_nacimiento'])): ?>
                    <span class="error-msg"><?= htmlspecialchars($errors['fecha_nacimiento'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field full">
                    <label for="direccion">Dirección <span class="opt">(opcional)</span></label>
                    <input type="text" id="direccion" name="direccion"
                           value="<?= htmlspecialchars($input['direccion'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="255" placeholder="Ej. Jr. Amazonas 123, Tocache">
                </div>

            </div>

            <p class="form-section-title">Contacto</p>
            <div class="form-grid">

                <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
                    <label for="email">Correo electrónico <span class="opt">(opcional)</span></label>
                    <input type="email" id="email" name="email"
                           value="<?= htmlspecialchars($input['email'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="100" placeholder="correo@ejemplo.com">
                    <?php if (isset($errors['email'])): ?>
                    <span class="error-msg"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['telefono']) ? 'has-error' : '' ?>">
                    <label for="telefono">Teléfono <span class="opt">(opcional)</span></label>
                    <input type="tel" id="telefono" name="telefono"
                           value="<?= htmlspecialchars($input['telefono'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="20" placeholder="Ej. 987 654 321">
                    <?php if (isset($errors['telefono'])): ?>
                    <span class="error-msg"><?= htmlspecialchars($errors['telefono'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn-submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M22 11.08V12a10 10 0 11-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    Confirmar inscripción
                </button>
            </div>
        </form>
    </div>

<?php endif; ?>

</div><!-- /page-wrap -->

<footer class="site-footer">
    &copy; <?= date('Y') ?> Industria Agroecológica Tocache SAC &mdash;
    <a href="<?= BASE_URL ?>">Academy</a>
</footer>

<script>
(function () {
    'use strict';

    var dniInput   = document.getElementById('dni');
    var dniStatus  = document.getElementById('dni-status');
    var fields     = ['nombre_completo', 'profesion', 'empresa', 'fecha_nacimiento', 'direccion', 'email', 'telefono'];

    if (!dniInput || !dniStatus) return;

    // Mayúsculas en tiempo real
    dniInput.addEventListener('input', function () {
        this.value = this.value.toUpperCase();
    });

    // Autocomplete al perder foco
    dniInput.addEventListener('blur', function () {
        var dni = this.value.trim();
        if (dni.length < 6 || !/^[A-Za-z0-9]{6,20}$/.test(dni)) {
            dniStatus.className = 'dni-status';
            dniStatus.innerHTML = '';
            return;
        }

        setStatus('loading', svgSpinner(), 'Buscando\u2026');

        var url = '<?= BASE_URL ?>/registro/buscar_dni.php?dni=' + encodeURIComponent(dni);

        var xhr = new XMLHttpRequest();
        xhr.open('GET', url, true);
        xhr.onreadystatechange = function () {
            if (xhr.readyState !== 4) return;
            if (xhr.status !== 200) {
                setStatus('not-found', svgInfo(), 'Participante nuevo');
                return;
            }
            var data = null;
            try { data = JSON.parse(xhr.responseText); } catch (e) {}

            if (data && data.nombre_completo) {
                fillFields(data);
                setStatus('found', svgCheck(), 'Datos autocompletados');
            } else {
                setStatus('not-found', svgInfo(), 'Participante nuevo');
            }
        };
        xhr.send();
    });

    function fillFields(data) {
        fields.forEach(function (name) {
            var el = document.getElementById(name);
            if (el && data[name] !== undefined) {
                el.value = data[name];
            }
        });
    }

    function setStatus(cls, icon, text) {
        dniStatus.className = 'dni-status ' + cls;
        dniStatus.innerHTML = icon + text;
    }

    function svgCheck() {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>';
    }
    function svgInfo() {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="8"/><line x1="12" y1="12" x2="12" y2="16"/></svg>';
    }
    function svgSpinner() {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:spin .7s linear infinite"><path d="M21 12a9 9 0 11-6.219-8.56"/></svg>'
            + '<style>@keyframes spin{to{transform:rotate(360deg)}}</style>';
    }
})();
</script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
