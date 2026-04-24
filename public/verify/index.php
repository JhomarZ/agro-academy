<?php
/**
 * public/verify/index.php
 * Verificación pública de certificados digitales.
 * URL: academy.industriaagroecologica.pe/verify/?code=UUID
 * Diseño dos columnas — identidad Industria Agroecológica Tocache SAC.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../core/config.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../core/helpers.php';

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ─── Validar y consultar ──────────────────────────────────────────────────────

$code  = trim(isset($_GET['code']) ? $_GET['code'] : '');
$found = null;
$error = '';
$valid = false;

if ($code !== '') {
    if (!is_valid_uuid($code)) {
        $error = 'El código no tiene un formato válido.';
    } else {
        $found = DB::fetchOne(
            "SELECT cp.codigo_unico,
                    cp.fecha_emision,
                    cp.anulado,
                    p.nombre_completo,
                    c.nombre    AS curso_nombre,
                    e.nombre_edicion,
                    e.fecha_inicio,
                    e.fecha_fin,
                    e.total_horas,
                    e.instructor
               FROM certificado_participante cp
               JOIN matriculas    m    ON cp.matricula_id   = m.id
               JOIN participantes p    ON m.participante_id = p.id
               JOIN certificados  cert ON cp.certificado_id = cert.id
               JOIN cursos        c    ON cert.curso_id     = c.id
               JOIN ediciones     e    ON m.edicion_id      = e.id
              WHERE cp.codigo_unico = :code
              LIMIT 1",
            array(':code' => $code)
        );
        if (!$found) {
            $error = 'No se encontró ningún certificado con ese código.';
        } else {
            $valid = !(bool)$found['anulado'];
        }
    }
}

// ─── Helpers de presentación ──────────────────────────────────────────────────

$url_verificacion = VERIFY_URL . '/?code=' . $code;

function fmt_fecha($fecha)
{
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
    <title>Verificación de certificado — Academy IAP</title>

    <?php if ($found): ?>
    <!-- Open Graph para compartir en LinkedIn -->
    <meta name="description" content="Certificado digital de <?= htmlspecialchars($found['nombre_completo'], ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($found['curso_nombre'], ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="Certificado de <?= htmlspecialchars($found['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($found['nombre_completo'], ENT_QUOTES, 'UTF-8') ?> completó el curso «<?= htmlspecialchars($found['curso_nombre'], ENT_QUOTES, 'UTF-8') ?>»">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars($url_verificacion, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="<?= htmlspecialchars(BASE_URL . '/assets/img/logo.png', ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --verde-oscuro: #1a3d2b;
            --verde-medio:  #2d6a4f;
            --verde-claro:  #40916c;
            --verde-suave:  #d8f3dc;
            --crema:        #f8f4ef;
            --blanco:       #ffffff;
            --gris-texto:   #374151;
            --gris-medio:   #6b7280;
            --gris-borde:   #e5e7eb;
            --rojo:         #dc2626;
            --rojo-suave:   #fef2f2;
            --dorado:       #c9a84c;
        }

        html, body {
            height: 100%;
            font-family: 'Inter', system-ui, sans-serif;
            color: var(--gris-texto);
        }

        a { color: inherit; text-decoration: none; }

        /* ── Layout dos columnas ────────────────────────────────────────────── */
        .page {
            display: flex;
            min-height: 100vh;
        }

        /* ── Panel izquierdo ────────────────────────────────────────────────── */
        .left-panel {
            width: 380px;
            flex-shrink: 0;
            background: var(--verde-oscuro);
            position: sticky;
            top: 0;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2.5rem;
            text-align: center;
            z-index: 10;
        }

        /* Patrón decorativo de fondo */
        .left-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse at 20% 80%, rgba(64,145,108,.25) 0%, transparent 55%),
                radial-gradient(ellipse at 80% 20%, rgba(45,106,79,.3) 0%, transparent 50%);
        }

        /* Patrón geométrico sutil */
        .left-panel::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .left-content {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1.25rem;
        }

        .left-logo {
            width: 90px;
            height: 90px;
            object-fit: contain;
            filter: drop-shadow(0 4px 12px rgba(0,0,0,.3));
            border-radius: 50%;
            background: rgba(255,255,255,.08);
            padding: 12px;
        }

        .left-divider {
            width: 40px;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--dorado), transparent);
            border-radius: 2px;
        }

        .left-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: #fff;
            line-height: 1.2;
        }

        .left-subtitle {
            font-size: .8rem;
            font-weight: 600;
            color: rgba(255,255,255,.65);
            letter-spacing: .04em;
            line-height: 1.5;
        }

        .left-tagline {
            font-size: .72rem;
            color: rgba(255,255,255,.4);
            line-height: 1.7;
            max-width: 240px;
            margin-top: .25rem;
        }

        /* Hoja decorativa SVG */
        .left-leaf {
            position: absolute;
            bottom: -20px;
            right: -20px;
            width: 160px;
            opacity: .06;
        }

        .left-leaf-tl {
            position: absolute;
            top: -20px;
            left: -20px;
            width: 120px;
            opacity: .05;
            transform: rotate(180deg);
        }

        /* ── Panel derecho ──────────────────────────────────────────────────── */
        .right-panel {
            flex: 1;
            background: var(--crema);
            min-height: 100vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        .right-inner {
            flex: 1;
            max-width: 560px;
            margin: 0 auto;
            padding: 3rem 2rem 4rem;
            width: 100%;
        }

        /* ── Logo pequeño en derecha ────────────────────────────────────────── */
        .right-logo-bar {
            display: flex;
            align-items: center;
            gap: .65rem;
            margin-bottom: 2rem;
        }

        .right-logo-bar img {
            height: 36px;
            width: auto;
        }

        .right-logo-bar-text strong {
            display: block;
            font-size: .8rem;
            font-weight: 700;
            color: var(--verde-oscuro);
            line-height: 1.2;
        }

        .right-logo-bar-text span {
            font-size: .68rem;
            color: var(--gris-medio);
        }

        /* ── Título sección ─────────────────────────────────────────────────── */
        .verify-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--verde-oscuro);
            margin-bottom: .4rem;
        }

        .verify-intro {
            font-size: .85rem;
            color: var(--gris-medio);
            line-height: 1.6;
            margin-bottom: 1.75rem;
        }

        /* ── Badge de estado ────────────────────────────────────────────────── */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .55rem 1.1rem;
            border-radius: 999px;
            font-size: .82rem;
            font-weight: 700;
            margin-bottom: 1.75rem;
            border: 2px solid;
        }

        .status-badge.valido {
            background: var(--verde-suave);
            border-color: #74c69d;
            color: var(--verde-oscuro);
        }

        .status-badge.anulado {
            background: var(--rojo-suave);
            border-color: #fca5a5;
            color: var(--rojo);
        }

        .status-badge.neutral {
            background: #f3f4f6;
            border-color: var(--gris-borde);
            color: var(--gris-medio);
        }

        .status-badge svg { width: 16px; height: 16px; }

        /* ── Mensaje de error / vacío ───────────────────────────────────────── */
        .info-box {
            background: var(--blanco);
            border: 1.5px solid var(--gris-borde);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.75rem;
            font-size: .875rem;
            color: var(--gris-medio);
            line-height: 1.6;
        }

        .info-box.error {
            background: var(--rojo-suave);
            border-color: #fecaca;
            color: #b91c1c;
        }

        /* ── Checklist de datos ─────────────────────────────────────────────── */
        .cert-checklist {
            display: flex;
            flex-direction: column;
            gap: .6rem;
            margin-bottom: 2rem;
        }

        .check-item {
            display: flex;
            align-items: flex-start;
            gap: .75rem;
            padding: .85rem 1rem;
            background: var(--blanco);
            border: 1px solid var(--gris-borde);
            border-radius: 10px;
            transition: box-shadow .15s;
        }

        .check-item:hover { box-shadow: 0 2px 8px rgba(26,61,43,.06); }

        .check-icon {
            width: 22px;
            height: 22px;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .check-icon.valid  { color: var(--verde-medio); }
        .check-icon.dimmed { color: var(--gris-medio);  }

        .check-content { flex: 1; min-width: 0; }

        .check-label {
            display: block;
            font-size: .65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .07em;
            color: var(--gris-medio);
            margin-bottom: .2rem;
        }

        .check-value {
            font-size: .9rem;
            font-weight: 600;
            color: var(--gris-texto);
            word-break: break-word;
        }

        .check-item.accent .check-value { color: var(--verde-oscuro); }

        /* ── Separador ──────────────────────────────────────────────────────── */
        .divider {
            border: none;
            border-top: 1px solid var(--gris-borde);
            margin: 1.75rem 0;
        }

        /* ── Medalla SVG ────────────────────────────────────────────────────── */
        .medal-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .75rem;
            margin-bottom: 1.75rem;
        }

        .medal-label {
            font-size: .72rem;
            color: var(--gris-medio);
            text-align: center;
            letter-spacing: .04em;
            text-transform: uppercase;
            font-weight: 600;
        }

        /* ── Código único ───────────────────────────────────────────────────── */
        .cert-code-box {
            background: var(--blanco);
            border: 1.5px solid var(--gris-borde);
            border-radius: 10px;
            padding: .85rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-bottom: 1.5rem;
        }

        .cert-code-label {
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--gris-medio);
            display: block;
            margin-bottom: .2rem;
        }

        .cert-code-value {
            font-family: monospace;
            font-size: .82rem;
            color: var(--gris-texto);
            word-break: break-all;
        }

        .btn-copy-code {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            padding: .4rem .7rem;
            background: var(--verde-suave);
            border: 1.5px solid #b7e4c7;
            border-radius: 6px;
            font-size: .72rem;
            font-weight: 600;
            color: var(--verde-medio);
            cursor: pointer;
            font-family: inherit;
            transition: background .15s;
            flex-shrink: 0;
        }
        .btn-copy-code:hover { background: #b7e4c7; }
        .btn-copy-code svg { width: 12px; height: 12px; }

        /* ── Compartir LinkedIn ─────────────────────────────────────────────── */
        .share-bar {
            display: flex;
            gap: .65rem;
            flex-wrap: wrap;
        }

        .btn-linkedin {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .6rem 1.1rem;
            background: #0a66c2;
            color: #fff;
            border-radius: 8px;
            font-size: .82rem;
            font-weight: 600;
            transition: opacity .15s;
            box-shadow: 0 2px 8px rgba(10,102,194,.25);
        }
        .btn-linkedin:hover { opacity: .88; }
        .btn-linkedin svg { width: 15px; height: 15px; }

        /* ── Footer del panel derecho ───────────────────────────────────────── */
        .right-footer {
            background: var(--blanco);
            border-top: 1px solid var(--gris-borde);
            padding: 1rem 2rem;
            font-size: .72rem;
            color: var(--gris-medio);
            text-align: center;
            line-height: 1.7;
        }

        /* ── Responsive ─────────────────────────────────────────────────────── */
        @media (max-width: 820px) {
            .left-panel { width: 300px; }
            .left-title  { font-size: 1.3rem; }
        }

        @media (max-width: 640px) {
            .page { flex-direction: column; }

            .left-panel {
                width: 100%;
                height: auto;
                position: relative;
                padding: 2rem 1.5rem;
                min-height: 0;
            }

            .left-logo { width: 64px; height: 64px; padding: 8px; }
            .left-title { font-size: 1.2rem; }
            .left-tagline { display: none; }

            .right-panel { min-height: auto; }
            .right-inner { padding: 1.75rem 1.25rem 3rem; }
        }
    </style>
</head>
<body>

<div class="page">

    <!-- ─── Panel izquierdo ───────────────────────────────────────────────── -->
    <aside class="left-panel">

        <!-- Hoja decorativa esquina inferior derecha -->
        <svg class="left-leaf" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M190 10 C190 10 20 30 10 190 C60 140 120 80 190 10Z" fill="white"/>
            <path d="M150 10 C150 10 10 60 10 150 C50 110 100 60 150 10Z" fill="white"/>
        </svg>

        <!-- Hoja decorativa esquina superior izquierda -->
        <svg class="left-leaf-tl" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M190 10 C190 10 20 30 10 190 C60 140 120 80 190 10Z" fill="white"/>
        </svg>

        <div class="left-content">
            <img src="<?= BASE_URL ?>/assets/img/logo.png"
                 alt="Logo Industria Agroecológica Tocache SAC"
                 class="left-logo">

            <div class="left-divider"></div>

            <h1 class="left-title">Academy</h1>

            <p class="left-subtitle">Industria Agroecológica Tocache SAC</p>

            <p class="left-tagline">
                Sistema de certificados digitales verificables.
                Accede a la autenticidad de tus credenciales académicas en línea.
            </p>
        </div>
    </aside>

    <!-- ─── Panel derecho ─────────────────────────────────────────────────── -->
    <div class="right-panel">
        <div class="right-inner">

            <!-- Logo pequeño -->
            <div class="right-logo-bar">
                <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Logo">
                <div class="right-logo-bar-text">
                    <strong>Industria Agroecológica Tocache SAC</strong>
                    <span>Verificación de certificados</span>
                </div>
            </div>

            <h2 class="verify-title">Verificación de Certificado</h2>
            <p class="verify-intro">
                Industria Agroecológica Tocache SAC certifica que el siguiente certificado es válido y fue emitido por nuestra institución.
            </p>

            <?php if ($code === ''): ?>
            <!-- Sin código -->
            <span class="status-badge neutral">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                Código no proporcionado
            </span>
            <div class="info-box">
                Ingresa un código de certificado en la URL para verificar su autenticidad.<br>
                Ejemplo: <code style="font-size:.82rem"><?= VERIFY_URL ?>/?code=xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx</code>
            </div>

            <?php elseif ($error && !$found): ?>
            <!-- Error / no encontrado -->
            <span class="status-badge anulado">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                Código no válido
            </span>
            <div class="info-box error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?> Verifica que el código sea correcto e inténtalo de nuevo.
            </div>

            <?php elseif ($found): ?>

            <?php if ($valid): ?>
            <!-- Certificado válido -->
            <span class="status-badge valido">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                Certificado Válido
            </span>
            <?php else: ?>
            <!-- Certificado anulado -->
            <span class="status-badge anulado">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                Certificado Anulado
            </span>
            <?php endif; ?>

            <!-- Checklist de datos -->
            <div class="cert-checklist">

                <div class="check-item accent">
                    <svg class="check-icon <?= $valid ? 'valid' : 'dimmed' ?>" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <div class="check-content">
                        <span class="check-label">Participante</span>
                        <span class="check-value"><?= htmlspecialchars($found['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <div class="check-item">
                    <svg class="check-icon <?= $valid ? 'valid' : 'dimmed' ?>" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <div class="check-content">
                        <span class="check-label">Curso</span>
                        <span class="check-value"><?= htmlspecialchars($found['curso_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <div class="check-item">
                    <svg class="check-icon <?= $valid ? 'valid' : 'dimmed' ?>" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <div class="check-content">
                        <span class="check-label">Edición</span>
                        <span class="check-value"><?= htmlspecialchars($found['nombre_edicion'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <div class="check-item">
                    <svg class="check-icon <?= $valid ? 'valid' : 'dimmed' ?>" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <div class="check-content">
                        <span class="check-label">Inicio</span>
                        <span class="check-value"><?= htmlspecialchars(fmt_fecha($found['fecha_inicio']), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <div class="check-item">
                    <svg class="check-icon <?= $valid ? 'valid' : 'dimmed' ?>" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <div class="check-content">
                        <span class="check-label">Fin</span>
                        <span class="check-value"><?= htmlspecialchars(fmt_fecha($found['fecha_fin']), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <?php if ($found['total_horas']): ?>
                <div class="check-item">
                    <svg class="check-icon <?= $valid ? 'valid' : 'dimmed' ?>" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <div class="check-content">
                        <span class="check-label">Horas</span>
                        <span class="check-value"><?= (int)$found['total_horas'] ?>h académicas</span>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($found['instructor']): ?>
                <div class="check-item">
                    <svg class="check-icon <?= $valid ? 'valid' : 'dimmed' ?>" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <div class="check-content">
                        <span class="check-label">Instructor</span>
                        <span class="check-value"><?= htmlspecialchars($found['instructor'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>
                <?php endif; ?>

            </div><!-- /.cert-checklist -->

            <hr class="divider">

            <!-- Medalla / sello SVG -->
            <?php if ($valid): ?>
            <div class="medal-wrap">
                <svg viewBox="0 0 100 130" fill="none" xmlns="http://www.w3.org/2000/svg" width="80" height="104" aria-label="Sello de certificado válido">
                    <!-- Cintas -->
                    <polygon points="28,4 44,4 44,60 28,76" fill="#1a3d2b"/>
                    <polygon points="56,4 72,4 72,76 56,60" fill="#2d6a4f"/>
                    <polygon points="28,4 44,4 36,14" fill="#0f2619"/>
                    <polygon points="56,4 72,4 64,14" fill="#1a3d2b"/>
                    <!-- Círculo exterior (sombra) -->
                    <circle cx="50" cy="93" r="34" fill="rgba(0,0,0,.15)"/>
                    <!-- Círculo exterior -->
                    <circle cx="50" cy="91" r="34" fill="#1a3d2b"/>
                    <!-- Anillo dorado -->
                    <circle cx="50" cy="91" r="29" fill="none" stroke="#c9a84c" stroke-width="2"/>
                    <!-- Círculo interior -->
                    <circle cx="50" cy="91" r="26" fill="#2d6a4f"/>
                    <!-- Checkmark dorado -->
                    <path d="M36 91 L45 100 L64 81" stroke="#f0d080" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span class="medal-label">Certificado auténtico verificado</span>
            </div>
            <?php endif; ?>

            <!-- Código único truncado -->
            <!-- 
            <div class="cert-code-box">
                <div>
                    <span class="cert-code-label">Código único</span>
                    <span class="cert-code-value"><?= htmlspecialchars(substr($found['codigo_unico'], 0, 18), ENT_QUOTES, 'UTF-8') ?>…</span>
                </div>
                <button class="btn-copy-code" onclick="copyCode()" id="btn-copy-code" title="Copiar código completo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                    Copiar
                </button>
            </div>
            -->

            <!-- Compartir en LinkedIn (solo si válido) 
            <?php if ($valid): ?>
            <?php
            $li_url = 'https://www.linkedin.com/shareArticle?mini=true'
                . '&url=' . urlencode($url_verificacion)
                . '&title=' . urlencode('Certificado de ' . $found['nombre_completo'])
                . '&summary=' . urlencode($found['nombre_completo'] . ' completó el curso «' . $found['curso_nombre'] . '» — Industria Agroecológica Tocache SAC');
            ?>
            <div class="share-bar">
                <a href="<?= htmlspecialchars($li_url, ENT_QUOTES, 'UTF-8') ?>"
                   target="_blank" rel="noopener noreferrer" class="btn-linkedin">
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                    Compartir en LinkedIn
                </a>
            </div>-->
            <?php endif; ?>

            <?php endif; /* $found */ ?>

        </div><!-- /.right-inner -->

        <!-- Footer del panel derecho -->
        <div class="right-footer">
            Certificado emitido por
            <a href="<?= DOMAIN_PRINCIPAL ?>" target="_blank" rel="noopener" style="color:var(--verde-medio)">Industria Agroecológica Tocache SAC</a>.
            La autenticidad de este documento puede verificarse en cualquier momento.
            &copy; <?= date('Y') ?> — Desarrollado por AlfilTech
        </div>
    </div><!-- /.right-panel -->

</div><!-- /.page -->

<?php if ($found): ?>
<script>
var fullCode = <?= json_encode($found['codigo_unico']) ?>;
function copyCode() {
    navigator.clipboard.writeText(fullCode).then(function() {
        var btn = document.getElementById('btn-copy-code');
        btn.textContent = '¡Copiado!';
        setTimeout(function() {
            btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:12px;height:12px;vertical-align:middle;margin-right:3px"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>Copiar';
        }, 2000);
    });
}
</script>
<?php endif; ?>
</body>
</html>
