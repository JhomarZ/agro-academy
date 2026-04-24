<?php
/**
 * public/admin/certificados/preview.php
 * Vista previa protegida del certificado — solo administradores.
 * Permite revisar e imprimir un certificado antes o después de emitirlo.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../../core/auth.php';
require_once __DIR__ . '/../../../core/helpers.php';
require_once __DIR__ . '/../../../core/qr.php';
require_login();

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ─── Parámetros ───────────────────────────────────────────────────────────────

$code = trim(isset($_GET['code']) ? $_GET['code'] : '');
$edicion_id = filter_var(
    isset($_GET['edicion_id']) ? $_GET['edicion_id'] : 0,
    FILTER_VALIDATE_INT,
    array('options' => array('min_range' => 1))
);

$found  = null;
$error  = '';
$valid  = false;
$img_generada_ok = false;

// ─── Validar y consultar ──────────────────────────────────────────────────────

if ($code === '') {
    $error = 'No se proporcionó código de certificado.';
} elseif (!is_valid_uuid($code)) {
    $error = 'El código proporcionado no tiene formato UUID válido.';
} else {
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
          LIMIT 1",
        array(':code' => $code)
    );
    if (!$found) {
        $error = 'No se encontró ningún certificado con ese código.';
    } else {
        $valid = !(bool)$found['anulado'];
    }
}

// ─── Generación lazy de QR e imagen ──────────────────────────────────────────

if ($found && $valid) {
    try { generar_qr($code); } catch (Exception $ex) { /* no crítico */ }

    $img_gen_path = PUBLIC_PATH . '/assets/img/generados/' . $found['codigo_unico'] . '.jpg';
    $debe_regenerar = !file_exists($img_gen_path);
    if (!$debe_regenerar) {
        $base_path = CERT_IMG_PATH . '/' . basename($found['modelo_imagen']);
        if (file_exists($base_path) && filemtime($base_path) > filemtime($img_gen_path)) {
            $debe_regenerar = true;
        }
    }
    if ($debe_regenerar) {
        try {
            generar_imagen_certificado(array(
                'nombre'        => $found['nombre_completo'],
                'dni'           => $found['dni'],
                'curso'         => $found['descripcion_logro'],
                'fecha'         => $found['fecha_emision'],
                'codigo_unico'  => $found['codigo_unico'],
                'modelo_imagen' => $found['modelo_imagen'],
            ));
        } catch (Exception $ex) { /* no crítico */ }
    }
    $img_generada_ok = file_exists($img_gen_path);
}

// ─── Helpers de presentación ──────────────────────────────────────────────────

$volver_url = ADMIN_URL . '/certificados/emitir.php'
    . ($edicion_id ? '?edicion_id=' . (int)$edicion_id . '#emisiones' : '');

$cert = $found;
$url_imagen_cert = ($cert && $valid && $img_generada_ok)
    ? url_imagen_certificado($cert['codigo_unico'])
    : '';
$fecha_emision = $cert ? fecha_larga($cert['fecha_emision']) : '';
$estado_clase  = $valid ? 'valido' : 'anulado';
$estado_texto  = $valid ? 'Certificado válido' : ($cert ? 'Certificado anulado' : 'No encontrado');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vista previa — <?= $cert ? htmlspecialchars($cert['nombre_completo'], ENT_QUOTES, 'UTF-8') : 'Certificado' ?> — Academy IAP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --verde-oscuro: #1a3d2b;
            --verde-medio:  #2d6a4f;
            --verde-claro:  #40916c;
            --verde-suave:  #d8f3dc;
            --crema:        #faf8f4;
            --blanco:       #ffffff;
            --gris-texto:   #374151;
            --gris-medio:   #6b7280;
            --gris-borde:   #e5e7eb;
            --rojo:         #dc2626;
            --rojo-suave:   #fef2f2;
            --dorado-claro: #f0d080;
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--crema);
            color: var(--gris-texto);
            min-height: 100vh;
        }

        a { color: inherit; text-decoration: none; }

        /* ── Admin bar ──────────────────────────────────────────────────────── */
        .admin-bar {
            background: var(--verde-oscuro);
            padding: .7rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .admin-bar-left { display: flex; align-items: center; gap: .75rem; }

        .btn-volver {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .4rem .875rem;
            background: rgba(255,255,255,.1);
            border: 1px solid rgba(255,255,255,.2);
            border-radius: 6px;
            color: rgba(255,255,255,.85);
            font-size: .8rem;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
            transition: background .15s;
            text-decoration: none;
        }
        .btn-volver:hover { background: rgba(255,255,255,.18); color: #fff; }
        .btn-volver svg { width: 14px; height: 14px; }

        .admin-bar-title {
            font-size: .82rem;
            font-weight: 600;
            color: rgba(255,255,255,.65);
        }

        .btn-print-bar {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .4rem .875rem;
            background: rgba(255,255,255,.15);
            border: 1px solid rgba(255,255,255,.25);
            border-radius: 6px;
            color: #fff;
            font-size: .8rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
            transition: background .15s;
        }
        .btn-print-bar:hover { background: rgba(255,255,255,.25); }
        .btn-print-bar svg { width: 14px; height: 14px; }

        /* ── Contenido ──────────────────────────────────────────────────────── */
        .main {
            max-width: 860px;
            margin: 0 auto;
            padding: 2rem 1.5rem 3rem;
        }

        /* ── Error ──────────────────────────────────────────────────────────── */
        .error-box {
            background: var(--rojo-suave);
            border: 1.5px solid #fecaca;
            border-radius: 12px;
            padding: 2.5rem;
            text-align: center;
            margin-top: 2rem;
        }
        .error-box svg { width: 40px; height: 40px; color: var(--rojo); margin-bottom: .75rem; }
        .error-box h2 { font-size: 1rem; font-weight: 700; color: var(--rojo); margin-bottom: .4rem; }
        .error-box p  { font-size: .875rem; color: #b91c1c; }

        /* ── Status banner ──────────────────────────────────────────────────── */
        .status-banner {
            border-radius: 14px;
            padding: 1.25rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 1.5rem;
            margin-bottom: 2rem;
            border: 2px solid;
        }
        .status-banner.valido  { background: var(--verde-suave); border-color: #74c69d; }
        .status-banner.anulado { background: var(--rojo-suave);  border-color: #fca5a5; }

        .status-icon {
            width: 48px; height: 48px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .status-banner.valido  .status-icon { background: #40916c; }
        .status-banner.anulado .status-icon { background: var(--rojo); }
        .status-icon svg { width: 26px; height: 26px; color: #fff; }

        .status-text h2 { font-size: 1.05rem; font-weight: 700; margin-bottom: .2rem; }
        .status-banner.valido  .status-text h2 { color: var(--verde-oscuro); }
        .status-banner.anulado .status-text h2 { color: var(--rojo); }
        .status-text p { font-size: .82rem; color: var(--gris-medio); line-height: 1.4; }

        /* ── Imagen generada ────────────────────────────────────────────────── */
        .cert-imagen {
            margin-bottom: 1.75rem;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 4px 32px rgba(26,61,43,.15), 0 1px 4px rgba(0,0,0,.08);
            border: 1px solid var(--gris-borde);
            background: #fff;
        }
        .cert-img-full { width: 100%; height: auto; display: block; }

        /* ── Fallback HTML ──────────────────────────────────────────────────── */
        .cert-card {
            background: var(--blanco);
            border-radius: 18px;
            box-shadow: 0 4px 32px rgba(26,61,43,.10), 0 1px 4px rgba(0,0,0,.06);
            overflow: hidden;
            margin-bottom: 1.75rem;
            border: 1px solid var(--gris-borde);
        }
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
            background: url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M20 20.5V18H0v5h5v5H0v5h20v-2.5h5V30H20v-5h5v-2.5H20zm5 5V23h5v2.5H25zM40 0H15v5H0v5h40V0z'/%3E%3C/g%3E%3C/svg%3E") repeat;
        }
        .cert-badge { position: relative; z-index: 1; display: flex; align-items: center; gap: .65rem; }
        .cert-badge-icon {
            width: 42px; height: 42px;
            background: rgba(255,255,255,.15);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
        }
        .cert-badge-icon svg { width: 22px; height: 22px; color: var(--dorado-claro); }
        .cert-badge-text strong { display: block; font-size: .78rem; font-weight: 700; color: rgba(255,255,255,.7); text-transform: uppercase; letter-spacing: .06em; }
        .cert-badge-text span   { font-size: 1.05rem; font-weight: 700; color: #fff; }

        .cert-body { padding: 1.5rem 2rem 2rem; }
        .cert-name {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 2rem; font-weight: 700;
            color: var(--verde-oscuro);
            line-height: 1.15; margin-bottom: .5rem;
        }
        .cert-logro { font-size: .9rem; color: var(--gris-medio); margin-bottom: 1.5rem; line-height: 1.6; }
        .cert-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.1rem 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--gris-borde);
        }
        .cert-field label { display: block; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--gris-medio); margin-bottom: .3rem; }
        .cert-field span  { font-size: .9rem; font-weight: 600; color: var(--gris-texto); }
        .cert-field.accent span { color: var(--verde-oscuro); }

        .cert-firma {
            display: flex; align-items: center; gap: 1rem;
            margin-top: 1.5rem; padding-top: 1.5rem;
            border-top: 1px solid var(--gris-borde);
        }
        .firma-img { max-height: 52px; max-width: 140px; object-fit: contain; opacity: .85; }
        .firma-texto strong { display: block; font-size: .875rem; font-weight: 700; color: var(--verde-oscuro); }
        .firma-texto span   { font-size: .78rem; color: var(--gris-medio); }

        /* ── Acciones ───────────────────────────────────────────────────────── */
        .cert-actions { display: flex; gap: .75rem; flex-wrap: wrap; margin-bottom: 1rem; }
        .btn-print {
            display: inline-flex; align-items: center; gap: .5rem;
            padding: .65rem 1.1rem;
            background: var(--verde-oscuro); color: #fff;
            border: none; border-radius: 8px;
            font-size: .875rem; font-weight: 600;
            cursor: pointer; font-family: inherit;
            transition: opacity .15s;
            box-shadow: 0 2px 8px rgba(26,61,43,.25);
        }
        .btn-print:hover { opacity: .85; }
        .btn-print svg { width: 15px; height: 15px; }

        /* ── Responsive ─────────────────────────────────────────────────────── */
        @media (max-width: 640px) {
            .cert-name { font-size: 1.5rem; }
            .cert-grid { grid-template-columns: 1fr; }
            .cert-body { padding: 1.25rem; }
            .cert-card-top { padding: 1.25rem; }
            .main { padding: 1.25rem 1rem 2rem; }
        }

        /* ── Impresión ──────────────────────────────────────────────────────── */
        @media print {
            .admin-bar,
            .status-banner,
            .cert-actions { display: none !important; }
            body { background: #fff; }
            .main { padding: 0; max-width: 100%; margin: 0; }
            .cert-imagen { border-radius: 0; box-shadow: none; border: none; margin-bottom: 0; }
            .cert-img-full { width: 100%; height: auto; page-break-inside: avoid; }
        }
    </style>
</head>
<body>

    <!-- Admin bar -->
    <div class="admin-bar">
        <div class="admin-bar-left">
            <a href="<?= htmlspecialchars($volver_url, ENT_QUOTES, 'UTF-8') ?>" class="btn-volver">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                Volver
            </a>
            <span class="admin-bar-title">Vista previa — Certificado</span>
        </div>
        <?php if ($img_generada_ok): ?>
        <button class="btn-print-bar" onclick="window.print()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Imprimir
        </button>
        <?php endif; ?>
    </div>

    <main class="main">

        <?php if ($error): ?>
        <!-- Error -->
        <div class="error-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            <h2>No se puede mostrar la vista previa</h2>
            <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <?php else: ?>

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
                    <p>Emitido el <?= htmlspecialchars($fecha_emision, ENT_QUOTES, 'UTF-8') ?>. Vista previa solo visible para administradores.</p>
                <?php elseif ($cert): ?>
                    <p>Este certificado fue anulado<?php if ($cert['anulado_at']): ?> el <?= htmlspecialchars(date('d/m/Y', strtotime($cert['anulado_at'])), ENT_QUOTES, 'UTF-8') ?><?php endif; ?>.<?php if ($cert['anulado_motivo']): ?> Motivo: <?= htmlspecialchars($cert['anulado_motivo'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Imagen del certificado (si existe) -->
        <?php if ($valid && $img_generada_ok): ?>
        <div class="cert-imagen">
            <img src="<?= htmlspecialchars($url_imagen_cert, ENT_QUOTES, 'UTF-8') ?>"
                 alt="Certificado de <?= htmlspecialchars($cert['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>"
                 class="cert-img-full">
        </div>

        <div class="cert-actions">
            <button class="btn-print" onclick="window.print()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Imprimir certificado
            </button>
        </div>

        <?php else: ?>

        <!-- Fallback: vista HTML del certificado -->
        <div class="cert-card">
            <div class="cert-card-top">
                <div class="cert-badge">
                    <div class="cert-badge-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
                    </div>
                    <div class="cert-badge-text">
                        <strong>Certificado de participación</strong>
                        <span><?= htmlspecialchars($cert['cert_titulo'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>
            </div>

            <div class="cert-body">
                <p class="cert-name"><?= htmlspecialchars($cert['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></p>

                <?php if ($cert['descripcion_logro']): ?>
                <p class="cert-logro"><?= htmlspecialchars($cert['descripcion_logro'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                <p class="cert-logro">Por haber participado satisfactoriamente en el curso.</p>
                <?php endif; ?>

                <div class="cert-grid">
                    <div class="cert-field accent">
                        <label>Curso</label>
                        <span><?= htmlspecialchars($cert['curso_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="cert-field">
                        <label>Fecha de emisión</label>
                        <span><?= htmlspecialchars($fecha_emision, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <?php if ($cert['total_horas']): ?>
                    <div class="cert-field">
                        <label>Duración</label>
                        <span><?= (int)$cert['total_horas'] ?> horas académicas</span>
                    </div>
                    <?php endif; ?>
                    <?php if ($cert['instructor']): ?>
                    <div class="cert-field">
                        <label>Instructor</label>
                        <span><?= htmlspecialchars($cert['instructor'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($cert['dni']): ?>
                    <div class="cert-field">
                        <label>DNI</label>
                        <span><?= htmlspecialchars($cert['dni'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($cert['profesion']): ?>
                    <div class="cert-field">
                        <label>Profesión</label>
                        <span><?= htmlspecialchars($cert['profesion'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="cert-firma">
                    <?php
                    $firma_path = $cert['firma_imagen_path']
                        ? CERT_IMG_PATH . '/' . $cert['firma_imagen_path']
                        : null;
                    ?>
                    <?php if ($firma_path && file_exists($firma_path)): ?>
                    <img class="firma-img"
                         src="<?= htmlspecialchars(BASE_URL . '/assets/img/certificados/' . $cert['firma_imagen_path'], ENT_QUOTES, 'UTF-8') ?>"
                         alt="Firma de <?= htmlspecialchars($cert['firma_nombre'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <div class="firma-texto">
                        <strong><?= htmlspecialchars($cert['firma_nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <span><?= htmlspecialchars($cert['firma_cargo'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($valid): ?>
        <div class="cert-actions">
            <span style="font-size:.8rem;color:var(--gris-medio)">
                La imagen del certificado se generará cuando exista una imagen base configurada.
            </span>
        </div>
        <?php endif; ?>

        <?php endif; ?>

        <?php endif; ?>

    </main>
</body>
</html>
