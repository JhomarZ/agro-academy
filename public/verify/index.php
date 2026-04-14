<?php
/**
 * public/verify/index.php
 * Verificación pública de certificados digitales.
 * URL: academy.industriaagroecologica.pe/verify/?code=UUID
 * Academy — Industria Agroecológica Peruana | AlfilTech
 */

require_once __DIR__ . '/../../core/config.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../core/qr.php';

// Headers de seguridad (sin auth, página pública)
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ─── Validar código ───────────────────────────────────────────────────────────

$code  = trim(isset($_GET['code']) ? $_GET['code'] : '');
$found = null;
$valid = false;

if ($code !== '') {
    if (!is_valid_uuid($code)) {
        // Código con formato inválido → redirigir al sitio principal
        header('Location: ' . DOMAIN_PRINCIPAL, true, 301);
        exit;
    }

    $found = DB::fetchOne(
        "SELECT cp.codigo_unico,
                cp.fecha_emision,
                cp.anulado,
                cp.anulado_motivo,
                cp.anulado_at,
                p.nombre_completo,
                p.dni,
                p.profesion,
                p.empresa,
                cert.titulo         AS cert_titulo,
                cert.descripcion_logro,
                cert.modelo_imagen,
                cert.firma_nombre,
                cert.firma_cargo,
                cert.firma_imagen_path,
                c.nombre            AS curso_nombre,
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
            AND cp.anulado = 0
          LIMIT 1",
        [':code' => $code]
    );

    if (!$found) {
        // Código no existe → redirigir al sitio principal
        header('Location: ' . DOMAIN_PRINCIPAL, true, 301);
        exit;
    }

    $valid = !(bool)$found['anulado'];

    // Generar QR si aún no existe (lazy generation)
    if ($valid) {
        try {
            generar_qr($code);
        } catch (\RuntimeException $e) {
            // No crítico
        }
    }
}

// Si no hay código → redirigir al sitio principal
if ($code === '') {
    header('Location: ' . DOMAIN_PRINCIPAL, true, 301);
    exit;
}

// ─── Helpers de presentación ─────────────────────────────────────────────────

$e = $found; // alias corto

$fecha_emision   = fecha_larga($e['fecha_emision']);
$url_verificacion = VERIFY_URL . '/?code=' . $e['codigo_unico'];
$url_qr           = $valid ? url_qr($e['codigo_unico']) : '';
$url_imagen_cert  = $valid ? url_imagen_certificado($e['codigo_unico']) : '';

$estado_clase = $valid ? 'valido' : 'anulado';
$estado_texto = $valid ? 'Certificado válido' : 'Certificado anulado';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $valid ? 'Certificado verificado' : 'Certificado anulado' ?> — Academy IAP</title>

    <!-- SEO / Open Graph para compartir en LinkedIn -->
    <meta name="description" content="Certificado digital de <?= htmlspecialchars($e['nombre_completo'], ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($e['cert_titulo'], ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($e['cert_titulo'], ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($e['nombre_completo'], ENT_QUOTES, 'UTF-8') ?> completó el curso «<?= htmlspecialchars($e['curso_nombre'], ENT_QUOTES, 'UTF-8') ?>» — <?= htmlspecialchars($fecha_emision, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars($url_verificacion, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="<?= htmlspecialchars(BASE_URL . '/assets/img/logo.png', ENT_QUOTES, 'UTF-8') ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        /* ── Reset & variables ──────────────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --verde-oscuro:  #1a3d2b;
            --verde-medio:   #2d6a4f;
            --verde-claro:   #40916c;
            --verde-suave:   #d8f3dc;
            --tierra:        #8b5e3c;
            --tierra-claro:  #c4956a;
            --crema:         #faf8f4;
            --dorado:        #c9a84c;
            --dorado-claro:  #f0d080;
            --blanco:        #ffffff;
            --gris-texto:    #374151;
            --gris-medio:    #6b7280;
            --gris-borde:    #e5e7eb;
            --rojo:          #dc2626;
            --rojo-suave:    #fef2f2;
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--crema);
            color: var(--gris-texto);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        a { color: inherit; text-decoration: none; }

        /* ── Header ─────────────────────────────────────────────────────────── */
        .site-header {
            background: var(--verde-oscuro);
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: .75rem;
        }

        .header-brand img {
            height: 50px;
            width: auto;
            opacity: .9;
        }

        .header-brand-text strong {
            display: block;
            font-size: .9rem;
            font-weight: 700;
            color: #fff;
            line-height: 1.2;
        }

        .header-brand-text span {
            font-size: .7rem;
            color: rgba(255,255,255,.55);
        }

        .header-tag {
            font-size: .72rem;
            font-weight: 600;
            color: rgba(255,255,255,.6);
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        /* ── Contenido principal ────────────────────────────────────────────── */
        .main {
            flex: 1;
            max-width: 860px;
            margin: 0 auto;
            width: 100%;
            padding: 2.5rem 1.5rem 4rem;
        }

        /* ── Banner de estado ───────────────────────────────────────────────── */
        .status-banner {
            border-radius: 14px;
            padding: 1.25rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            border: 2px solid;
        }

        .status-banner.valido {
            background: var(--verde-suave);
            border-color: #74c69d;
        }

        .status-banner.anulado {
            background: var(--rojo-suave);
            border-color: #fca5a5;
        }

        .status-icon {
            width: 48px; height: 48px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }

        .status-banner.valido .status-icon { background: #40916c; }
        .status-banner.anulado .status-icon { background: var(--rojo); }
        .status-icon svg { width: 26px; height: 26px; color: #fff; }

        .status-text h2 { font-size: 1.05rem; font-weight: 700; margin-bottom: .2rem; }
        .status-banner.valido  .status-text h2 { color: var(--verde-oscuro); }
        .status-banner.anulado .status-text h2 { color: var(--rojo); }
        .status-text p { font-size: .82rem; color: var(--gris-medio); line-height: 1.4; }

        /* ── Tarjeta del certificado ─────────────────────────────────────────── */
        .cert-card {
            background: var(--blanco);
            border-radius: 18px;
            box-shadow: 0 4px 32px rgba(26,61,43,.10), 0 1px 4px rgba(0,0,0,.06);
            overflow: hidden;
            margin-bottom: 1.75rem;
            border: 1px solid var(--gris-borde);
        }

        /* Franja decorativa superior */
        .cert-card-top {
            background: linear-gradient(135deg, var(--verde-oscuro) 0%, var(--verde-medio) 60%, var(--verde-claro) 100%);
            padding: 1.75rem 2rem;
            position: relative;
            overflow: hidden;
        }

        .cert-card-top::after {
            content: '';
            position: absolute;
            bottom: -1px; left: 0; right: 0;
            height: 24px;
            background: var(--blanco);
            border-radius: 24px 24px 0 0;
        }

        .cert-card-top::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M20 20.5V18H0v5h5v5H0v5h20v-2.5h5V30H20v-5h5v-2.5H20zm5 5V23h5v2.5H25zM40 0H15v5H0v5h40V0z'/%3E%3C/g%3E%3C/svg%3E") repeat;
        }

        .cert-badge {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: .65rem;
        }

        .cert-badge-icon {
            width: 42px; height: 42px;
            background: rgba(255,255,255,.15);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            backdrop-filter: blur(4px);
        }

        .cert-badge-icon svg { width: 22px; height: 22px; color: var(--dorado-claro); }

        .cert-badge-text strong { display: block; font-size: .78rem; font-weight: 700; color: rgba(255,255,255,.7); text-transform: uppercase; letter-spacing: .06em; }
        .cert-badge-text span   { font-size: 1.05rem; font-weight: 700; color: #fff; }

        /* Cuerpo de la tarjeta */
        .cert-body {
            padding: 1.5rem 2rem 2rem;
        }

        .cert-name {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 2rem;
            font-weight: 700;
            color: var(--verde-oscuro);
            line-height: 1.15;
            margin-bottom: .5rem;
        }

        .cert-logro {
            font-size: .9rem;
            color: var(--gris-medio);
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        /* Grid de datos */
        .cert-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.1rem 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--gris-borde);
        }

        .cert-field label {
            display: block;
            font-size: .68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--gris-medio);
            margin-bottom: .3rem;
        }

        .cert-field span {
            font-size: .9rem;
            font-weight: 600;
            color: var(--gris-texto);
        }

        .cert-field.accent span { color: var(--verde-oscuro); }

        /* Firma */
        .cert-firma {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--gris-borde);
        }

        .firma-img {
            max-height: 52px;
            max-width: 140px;
            object-fit: contain;
            opacity: .85;
        }

        .firma-texto strong {
            display: block;
            font-size: .875rem;
            font-weight: 700;
            color: var(--verde-oscuro);
        }

        .firma-texto span {
            font-size: .78rem;
            color: var(--gris-medio);
        }

        /* ── Panel de verificación ──────────────────────────────────────────── */
        .verify-panel {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 1.5rem;
            align-items: start;
            background: var(--blanco);
            border-radius: 14px;
            border: 1px solid var(--gris-borde);
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
            padding: 1.5rem;
            margin-bottom: 1.75rem;
        }

        .verify-info h3 {
            font-size: .85rem;
            font-weight: 700;
            color: var(--verde-oscuro);
            margin-bottom: .65rem;
            display: flex;
            align-items: center;
            gap: .45rem;
        }

        .verify-info h3 svg { width: 15px; height: 15px; }

        .verify-url {
            display: flex;
            align-items: center;
            gap: .5rem;
            background: var(--crema);
            border: 1px solid var(--gris-borde);
            border-radius: 8px;
            padding: .55rem .85rem;
            margin-bottom: .75rem;
        }

        .verify-url code {
            font-family: monospace;
            font-size: .78rem;
            color: var(--gris-texto);
            word-break: break-all;
            flex: 1;
        }

        .btn-copy {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .4rem .75rem;
            background: var(--verde-suave);
            border: 1.5px solid #b7e4c7;
            border-radius: 6px;
            font-size: .75rem;
            font-weight: 600;
            color: var(--verde-medio);
            cursor: pointer;
            transition: background .15s;
            flex-shrink: 0;
            font-family: inherit;
        }

        .btn-copy:hover { background: #b7e4c7; }
        .btn-copy svg { width: 13px; height: 13px; }

        .verify-meta {
            font-size: .78rem;
            color: var(--gris-medio);
            line-height: 1.7;
        }

        .verify-meta strong { color: var(--gris-texto); }

        /* QR */
        .qr-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .5rem;
        }

        .qr-wrap img {
            width: 110px; height: 110px;
            border-radius: 8px;
            border: 3px solid var(--verde-suave);
            padding: 4px;
            background: #fff;
        }

        .qr-label {
            font-size: .68rem;
            color: var(--gris-medio);
            text-align: center;
            line-height: 1.4;
        }

        /* ── Botones de acción ──────────────────────────────────────────────── */
        .cert-actions {
            display: flex;
            gap: .75rem;
            flex-wrap: wrap;
        }

        .btn-linkedin {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .65rem 1.25rem;
            background: #0a66c2;
            color: #fff;
            border-radius: 8px;
            font-size: .875rem;
            font-weight: 600;
            transition: opacity .15s, transform .15s;
            box-shadow: 0 2px 8px rgba(10,102,194,.3);
        }

        .btn-linkedin:hover { opacity: .9; transform: translateY(-1px); }
        .btn-linkedin svg { width: 16px; height: 16px; }

        .btn-share {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .65rem 1.1rem;
            background: var(--blanco);
            color: var(--gris-texto);
            border: 1.5px solid var(--gris-borde);
            border-radius: 8px;
            font-size: .875rem;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
            transition: background .15s;
        }

        .btn-share:hover { background: #f3f4f6; }
        .btn-share svg { width: 15px; height: 15px; }

        /* ── Footer ─────────────────────────────────────────────────────────── */
        .site-footer {
            background: var(--verde-oscuro);
            color: rgba(255,255,255,.55);
            text-align: center;
            padding: 1.25rem 1rem;
            font-size: .78rem;
            line-height: 1.8;
        }

        .site-footer a { color: rgba(255,255,255,.75); }
        .site-footer a:hover { color: #fff; }

        /* ── Responsive ─────────────────────────────────────────────────────── */
        @media (max-width: 640px) {
            .cert-name { font-size: 1.5rem; }
            .cert-grid { grid-template-columns: 1fr; }
            .verify-panel { grid-template-columns: 1fr; }
            .qr-wrap { flex-direction: row; justify-content: flex-start; }
            .cert-body { padding: 1.25rem; }
            .cert-card-top { padding: 1.25rem; }
            .main { padding: 1.5rem 1rem 3rem; }
        }
    </style>
</head>
<body>

    <!-- Header -->
    <header class="site-header">
        <a href="<?= DOMAIN_PRINCIPAL ?>" class="header-brand">
            <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Industria Agroecológica Peruana">
            <div class="header-brand-text">
                <strong>Academy</strong>
                <span>Industria Agroecológica Peruana</span>
            </div>
        </a>
        <span class="header-tag">Verificación de certificados</span>
    </header>

    <main class="main">

        <!-- Banner de estado -->
        <div class="status-banner <?= $estado_clase ?>">
            <div class="status-icon">
                <?php if ($valid): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                <?php endif; ?>
            </div>
            <div class="status-text">
                <h2><?= $estado_texto ?></h2>
                <?php if ($valid): ?>
                    <p>Este certificado es auténtico y ha sido emitido por Industria Agroecológica Peruana. Código verificado!.</p>
                <?php else: ?>
                    <p>Este certificado fue anulado<?php if ($e['anulado_at']): ?> el <?= htmlspecialchars(date('d/m/Y', strtotime($e['anulado_at'])), ENT_QUOTES, 'UTF-8') ?><?php endif; ?>.
                    <?php if ($e['anulado_motivo']): ?>
                        Motivo: <?= htmlspecialchars($e['anulado_motivo'], ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tarjeta del certificado -->
        <div class="cert-card">

            <div class="cert-card-top">
                <div class="cert-badge">
                    <div class="cert-badge-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
                    </div>
                    <div class="cert-badge-text">
                        <strong>Certificado de participación</strong>
                        <span><?= htmlspecialchars($e['cert_titulo'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>
            </div>

            <div class="cert-body">
                <p class="cert-name"><?= htmlspecialchars($e['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></p>

                <?php if ($e['descripcion_logro']): ?>
                <p class="cert-logro"><?= htmlspecialchars($e['descripcion_logro'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                <p class="cert-logro">Por haber participado satisfactoriamente en el curso.</p>
                <?php endif; ?>

                <div class="cert-grid">
                    <div class="cert-field accent">
                        <label>Curso</label>
                        <span><?= htmlspecialchars($e['curso_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="cert-field">
                        <label>Fecha de emisión</label>
                        <span><?= htmlspecialchars($fecha_emision, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <?php if ($e['total_horas']): ?>
                    <div class="cert-field">
                        <label>Duración</label>
                        <span><?= (int)$e['total_horas'] ?> horas académicas</span>
                    </div>
                    <?php endif; ?>
                    <?php if ($e['instructor']): ?>
                    <div class="cert-field">
                        <label>Instructor</label>
                        <span><?= htmlspecialchars($e['instructor'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($e['dni']): ?>
                    <div class="cert-field">
                        <label>DNI</label>
                        <span><?= htmlspecialchars($e['dni'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($e['profesion']): ?>
                    <div class="cert-field">
                        <label>Profesión</label>
                        <span><?= htmlspecialchars($e['profesion'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Firma -->
                <div class="cert-firma">
                    <?php
                    $firma_path = $e['firma_imagen_path']
                        ? CERT_IMG_PATH . '/' . $e['firma_imagen_path']
                        : null;
                    ?>
                    <?php if ($firma_path && file_exists($firma_path)): ?>
                        <img class="firma-img"
                             src="<?= htmlspecialchars(BASE_URL . '/assets/img/certificados/' . $e['firma_imagen_path'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="Firma de <?= htmlspecialchars($e['firma_nombre'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <div class="firma-texto">
                        <strong><?= htmlspecialchars($e['firma_nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <span><?= htmlspecialchars($e['firma_cargo'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel de verificación con QR -->
        <div class="verify-panel">
            <div class="verify-info">
                <h3>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    Verificación en línea
                </h3>
                <div class="verify-url">
                    <code><?= htmlspecialchars($url_verificacion, ENT_QUOTES, 'UTF-8') ?></code>
                    <button class="btn-copy" onclick="copyUrl()" id="btn-copy-url">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                        Copiar
                    </button>
                </div>
                <div class="verify-meta">
                    <strong>Código único:</strong> <?= htmlspecialchars($e['codigo_unico'], ENT_QUOTES, 'UTF-8') ?><br>
                    <strong>Emitido por:</strong> Industria Agroecológica Peruana<br>
                    <strong>Estado:</strong> <?= $valid ? '<span style="color:#2d6a4f;font-weight:600">Válido y activo</span>' : '<span style="color:#dc2626;font-weight:600">Anulado</span>' ?>
                </div>
            </div>

            <?php if ($valid && $url_qr !== ''): ?>
            <div class="qr-wrap">
                <img src="<?= htmlspecialchars($url_qr, ENT_QUOTES, 'UTF-8') ?>"
                     alt="Código QR de verificación"
                     onerror="this.style.display='none'">
                <span class="qr-label">Escanear para<br>verificar</span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Acciones -->
        <?php if ($valid): ?>
        <div class="cert-actions">
            <?php
            $li_url = 'https://www.linkedin.com/shareArticle?mini=true'
                . '&url=' . urlencode($url_verificacion)
                . '&title=' . urlencode($e['cert_titulo'])
                . '&summary=' . urlencode($e['nombre_completo'] . ' — ' . $e['curso_nombre']);
            ?>
            <a href="<?= htmlspecialchars($li_url, ENT_QUOTES, 'UTF-8') ?>"
               target="_blank" rel="noopener noreferrer" class="btn-linkedin">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                Compartir en LinkedIn
            </a>
            <button class="btn-share" onclick="shareNative()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                Compartir
            </button>
        </div>
        <?php endif; ?>

    </main>

    <footer class="site-footer">
        <div>
            Este certificado fue emitido por
            <a href="<?= DOMAIN_PRINCIPAL ?>" target="_blank" rel="noopener">Industria Agroecológica Peruana</a>.
            La autenticidad de este documento puede verificarse en cualquier momento mediante el código único o el QR.
        </div>
        <div>&copy; <?= date('Y') ?> Industria Agroecológica Peruana — Desarrollado por AlfilTech</div>
    </footer>

    <script>
    var verifyUrl = <?= json_encode($url_verificacion) ?>;

    function copyUrl() {
        navigator.clipboard.writeText(verifyUrl).then(function() {
            var btn = document.getElementById('btn-copy-url');
            btn.textContent = '¡Copiado!';
            setTimeout(function() { btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:13px;height:13px;vertical-align:middle;margin-right:4px"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>Copiar'; }, 2000);
        });
    }

    function shareNative() {
        if (navigator.share) {
            navigator.share({
                title: <?= json_encode($e['cert_titulo']) ?>,
                text:  <?= json_encode('Certificado de ' . $e['nombre_completo'] . ' — ' . $e['curso_nombre']) ?>,
                url:   verifyUrl
            });
        } else {
            copyUrl();
        }
    }
    </script>
</body>
</html>
