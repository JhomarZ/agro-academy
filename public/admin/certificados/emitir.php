<?php
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../../error_emitir.log');
error_reporting(E_ALL);
/**
 * admin/certificados/emitir.php
 * Emitir certificados a los aprobados de una edición (?edicion_id=X).
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../../core/auth.php';
require_once __DIR__ . '/../../../core/helpers.php';
require_once __DIR__ . '/../../../core/qr.php';
require_login();

// Validar edicion_id
$edicion_id = filter_var(isset($_GET['edicion_id']) ? $_GET['edicion_id'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$edicion_id) {
    header('Location: ' . ADMIN_URL . '/ediciones/index.php');
    exit;
}

// Cargar edición + curso
$edicion = DB::fetchOne(
    "SELECT e.id, e.nombre_edicion, e.fecha_inicio, e.fecha_fin, e.total_horas, e.instructor,
            cu.id AS curso_id, cu.nombre AS curso_nombre
       FROM ediciones e
       JOIN cursos cu ON cu.id = e.curso_id
      WHERE e.id = :id LIMIT 1",
    [':id' => $edicion_id]
);

if (!$edicion) {
    $_SESSION['flash'] = ['msg' => 'Edición no encontrada.', 'tipo' => 'error'];
    header('Location: ' . ADMIN_URL . '/ediciones/index.php');
    exit;
}

// Plantilla de certificado del curso
$plantilla = DB::fetchOne(
    "SELECT id, titulo FROM certificados WHERE curso_id = :cid AND activo = 1 ORDER BY id DESC LIMIT 1",
    [':cid' => $edicion['curso_id']]
);

// Matriculados elegibles: aprobado + culmino=1 + sin certificado activo aún
$elegibles = DB::fetchAll(
    "SELECT m.id AS matricula_id, p.nombre_completo, p.dni
       FROM matriculas m
       JOIN participantes p ON p.id = m.participante_id
      WHERE m.edicion_id = :eid
        AND m.estado = 'aprobado'
        AND m.culmino = 1
        AND m.id NOT IN (
            SELECT cp.matricula_id FROM certificado_participante cp WHERE cp.anulado = 0
        )
      ORDER BY p.nombre_completo ASC",
    [':eid' => $edicion_id]
);

// Emisiones ya realizadas para esta edición
$emisiones = DB::fetchAll(
    "SELECT cp.id, cp.codigo_unico, cp.fecha_emision, cp.anulado, cp.anulado_motivo,
            p.nombre_completo, p.dni
       FROM certificado_participante cp
       JOIN matriculas m ON m.id = cp.matricula_id
       JOIN participantes p ON p.id = m.participante_id
      WHERE m.edicion_id = :eid
      ORDER BY cp.created_at DESC",
    [':eid' => $edicion_id]
);

$errors = [];
$input  = [
    'matricula_id' => '',
    'fecha_emision'=> date('Y-m-d'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (!$plantilla) {
        $errors['general'] = 'No existe plantilla de certificado activa para este curso. Créala primero en Certificados.';
    }

    if (empty($errors)) {
        $input['matricula_id'] = trim(isset($_POST['matricula_id']) ? $_POST['matricula_id'] : '');
        $input['fecha_emision']= trim(isset($_POST['fecha_emision']) ? $_POST['fecha_emision'] : '');

        $mat_id = filter_var($input['matricula_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$mat_id) {
            $errors['matricula_id'] = 'Selecciona un participante.';
        } else {
            // Verificar que la matrícula pertenece a esta edición y cumple los criterios
            $mat_ok = DB::fetchOne(
                "SELECT id FROM matriculas
                  WHERE id = :id AND edicion_id = :eid AND estado = 'aprobado' AND culmino = 1 LIMIT 1",
                [':id' => $mat_id, ':eid' => $edicion_id]
            );
            if (!$mat_ok)
                $errors['matricula_id'] = 'Matrícula no válida para emisión.';

            // Verificar que no tenga ya certificado activo
            if (!isset($errors['matricula_id'])) {
                $ya = DB::fetchOne(
                    "SELECT id FROM certificado_participante WHERE matricula_id = :mid AND anulado = 0 LIMIT 1",
                    [':mid' => $mat_id]
                );
                if ($ya)
                    $errors['matricula_id'] = 'Este participante ya tiene un certificado activo para esta edición.';
            }
        }

        if ($input['fecha_emision'] === '')
            $errors['fecha_emision'] = 'La fecha de emisión es obligatoria.';
        elseif (!strtotime($input['fecha_emision']))
            $errors['fecha_emision'] = 'Fecha inválida.';
    }

    if (empty($errors)) {
        $codigo_unico = generate_uuid();

        try {
            generar_qr($codigo_unico);
        } catch (\RuntimeException $e) {
            // QR no crítico — continuar sin él
        }

        // Verificar si existe un registro anulado para reutilizar en lugar de INSERT
        $anulado_previo = DB::fetchOne(
            "SELECT id FROM certificado_participante
              WHERE certificado_id = :cid AND matricula_id = :mid AND anulado = 1 LIMIT 1",
            [':cid' => (int)$plantilla['id'], ':mid' => (int)$mat_id]
        );

        if ($anulado_previo) {
            // Reactivar el registro anulado con nuevo UUID y fecha (evita duplicate entry)
            DB::query(
                "UPDATE certificado_participante SET
                    anulado = 0,
                    anulado_motivo = NULL,
                    anulado_at = NULL,
                    codigo_unico = :uuid,
                    fecha_emision = :fecha
                  WHERE certificado_id = :cid
                    AND matricula_id = :mid
                    AND anulado = 1",
                [
                    ':uuid'  => $codigo_unico,
                    ':fecha' => $input['fecha_emision'],
                    ':cid'   => (int)$plantilla['id'],
                    ':mid'   => (int)$mat_id,
                ]
            );
        } else {
            DB::query(
                "INSERT INTO certificado_participante
                    (certificado_id, matricula_id, codigo_unico, fecha_emision)
                 VALUES (:cid, :mid, :uuid, :fecha)",
                [
                    ':cid'   => (int)$plantilla['id'],
                    ':mid'   => (int)$mat_id,
                    ':uuid'  => $codigo_unico,
                    ':fecha' => $input['fecha_emision'],
                ]
            );
        }

        $_SESSION['flash'] = [
            'msg'  => 'Certificado emitido correctamente. Código: ' . $codigo_unico,
            'tipo' => 'success',
        ];
        header('Location: ' . ADMIN_URL . '/certificados/emitir.php?edicion_id=' . $edicion_id . '#emisiones');
        exit;
    }
}

$flash = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
unset($_SESSION['flash']);

$page_title   = 'Emitir certificados';
$active_nav   = 'certificados';
$admin_nombre = htmlspecialchars($_SESSION['admin_user'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emitir certificados — Panel Academy</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --verde-oscuro:#1a3d2b; --verde-medio:#2d6a4f; --verde-claro:#40916c;
            --verde-suave:#d8f3dc; --fondo:#f3f4f6; --blanco:#ffffff;
            --gris-texto:#374151; --gris-medio:#6b7280; --gris-borde:#e5e7eb;
            --sidebar-w:240px; --topbar-h:64px; --radio:12px; --radio-sm:8px;
            --sombra:0 1px 4px rgba(0,0,0,.08); --transition:.18s ease;
        }
        html,body { height:100%; font-family:'Inter',system-ui,sans-serif; background:var(--fondo); color:var(--gris-texto); font-size:14px; }
        a { color:inherit; text-decoration:none; }
        .layout { display:flex; min-height:100vh; }
        .sidebar { width:var(--sidebar-w); background:var(--verde-oscuro); display:flex; flex-direction:column; position:fixed; top:0; left:0; height:100vh; z-index:100; transition:transform var(--transition); }
        .sidebar-brand { height:var(--topbar-h); display:flex; align-items:center; gap:.65rem; padding:0 1.25rem; border-bottom:1px solid rgba(255,255,255,.08); flex-shrink:0; }
        .sidebar-brand img { height:50px; width:auto; object-fit:contain; /*filter:brightness(0) invert(1);*/ opacity:.9; }
        .sidebar-brand-text strong { display:block; font-size:.85rem; font-weight:700; color:#fff; line-height:1.2; }
        .sidebar-brand-text span { font-size:.68rem; color:rgba(255,255,255,.5); }
        .sidebar-nav { flex:1; padding:1rem .75rem; overflow-y:auto; }
        .nav-label { font-size:.65rem; font-weight:600; letter-spacing:.08em; color:rgba(255,255,255,.35); text-transform:uppercase; padding:.75rem .5rem .35rem; }
        .nav-item { display:flex; align-items:center; gap:.65rem; padding:.6rem .75rem; border-radius:var(--radio-sm); color:rgba(255,255,255,.7); font-size:.875rem; font-weight:500; transition:background var(--transition),color var(--transition); cursor:pointer; margin-bottom:2px; }
        .nav-item:hover { background:rgba(255,255,255,.08); color:#fff; }
        .nav-item.active { background:rgba(255,255,255,.14); color:#fff; }
        .nav-item svg { width:18px; height:18px; flex-shrink:0; opacity:.8; }
        .nav-item.active svg { opacity:1; }
        .sidebar-footer { padding:1rem .75rem; border-top:1px solid rgba(255,255,255,.08); }
        .topbar { position:fixed; top:0; left:var(--sidebar-w); right:0; height:var(--topbar-h); background:var(--blanco); border-bottom:1px solid var(--gris-borde); display:flex; align-items:center; justify-content:space-between; padding:0 1.5rem; z-index:90; box-shadow:var(--sombra); }
        .topbar-left { display:flex; align-items:center; gap:.75rem; }
        .btn-menu { display:none; background:none; border:none; cursor:pointer; color:var(--gris-medio); padding:6px; border-radius:var(--radio-sm); }
        .btn-menu svg { width:20px; height:20px; }
        .topbar-title { font-size:1rem; font-weight:600; color:var(--verde-oscuro); }
        .topbar-right { display:flex; align-items:center; gap:1rem; }
        .admin-chip { display:flex; align-items:center; gap:.5rem; background:var(--verde-suave); border-radius:999px; padding:.3rem .85rem .3rem .4rem; }
        .admin-avatar { width:28px; height:28px; border-radius:50%; background:var(--verde-medio); display:flex; align-items:center; justify-content:center; color:#fff; font-size:.7rem; font-weight:700; }
        .admin-chip span { font-size:.8rem; font-weight:600; color:var(--verde-oscuro); }
        .btn-logout { display:flex; align-items:center; gap:.4rem; padding:.45rem .875rem; background:none; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); color:var(--gris-medio); font-size:.8rem; font-weight:500; font-family:inherit; cursor:pointer; transition:background var(--transition),border-color var(--transition),color var(--transition); }
        .btn-logout:hover { background:#fef2f2; border-color:#fecaca; color:#b91c1c; }
        .btn-logout svg { width:15px; height:15px; }
        .main { margin-left:var(--sidebar-w); margin-top:var(--topbar-h); padding:2rem 1.75rem; flex:1; min-width:0; }
        .page-header { display:flex; align-items:center; gap:.75rem; margin-bottom:.5rem; }
        .btn-back { display:inline-flex; align-items:center; gap:.4rem; padding:.5rem .875rem; background:var(--blanco); border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.82rem; font-weight:500; color:var(--gris-medio); transition:background var(--transition); }
        .btn-back:hover { background:var(--fondo); }
        .btn-back svg { width:15px; height:15px; }
        .page-header h1 { font-size:1.35rem; font-weight:700; color:var(--verde-oscuro); }
        .edicion-info { display:flex; align-items:center; gap:.65rem; margin-bottom:1.75rem; padding:.75rem 1rem; background:var(--verde-suave); border-radius:var(--radio-sm); font-size:.85rem; color:var(--verde-oscuro); flex-wrap:wrap; gap:.5rem 1.5rem; }
        .edicion-info svg { width:16px; height:16px; flex-shrink:0; }
        .edicion-info .detail { font-size:.78rem; color:var(--verde-medio); }
        .alert { padding:.8rem 1rem; border-radius:var(--radio-sm); font-size:.85rem; margin-bottom:1.5rem; display:flex; align-items:flex-start; gap:.6rem; line-height:1.5; }
        .alert-success { background:var(--verde-suave); border:1px solid #b7e4c7; color:var(--verde-oscuro); }
        .alert-error   { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; }
        .alert-warning { background:#fffbeb; border:1px solid #fde68a; color:#92400e; }
        .alert svg { width:16px; height:16px; flex-shrink:0; margin-top:1px; }
        .two-col { display:grid; grid-template-columns:400px 1fr; gap:1.5rem; align-items:start; }
        .form-card { background:var(--blanco); border-radius:var(--radio); border:1px solid var(--gris-borde); box-shadow:var(--sombra); padding:1.5rem; }
        .form-card h2 { font-size:.9rem; font-weight:700; color:var(--verde-oscuro); margin-bottom:1.25rem; padding-bottom:.75rem; border-bottom:1px solid var(--gris-borde); }
        .field { display:flex; flex-direction:column; gap:.35rem; margin-bottom:1.1rem; }
        .field label { font-size:.82rem; font-weight:600; color:var(--gris-texto); }
        .field select,.field input { padding:.65rem .875rem; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.9rem; font-family:inherit; color:var(--gris-texto); background:var(--blanco); transition:border-color var(--transition),box-shadow var(--transition); outline:none; width:100%; }
        .field select:focus,.field input:focus { border-color:var(--verde-claro); box-shadow:0 0 0 3px rgba(64,145,108,.12); }
        .field.has-error select,.field.has-error input { border-color:#f87171; }
        .error-msg { font-size:.75rem; color:#dc2626; }
        .btn-primary { display:inline-flex; align-items:center; gap:.45rem; padding:.7rem 1.35rem; background:linear-gradient(135deg,var(--verde-medio),var(--verde-claro)); color:#fff; border:none; border-radius:var(--radio-sm); font-size:.875rem; font-weight:600; font-family:inherit; cursor:pointer; width:100%; justify-content:center; transition:opacity var(--transition); box-shadow:0 2px 8px rgba(45,106,79,.3); }
        .btn-primary:hover { opacity:.9; }
        .no-elegibles { padding:1.1rem; background:var(--fondo); border-radius:var(--radio-sm); font-size:.82rem; color:var(--gris-medio); text-align:center; }
        /* Tabla emisiones */
        .section { background:var(--blanco); border-radius:var(--radio); border:1px solid var(--gris-borde); box-shadow:var(--sombra); overflow:hidden; }
        .section-header { padding:1rem 1.25rem; border-bottom:1px solid var(--gris-borde); display:flex; align-items:center; justify-content:space-between; }
        .section-header h2 { font-size:.9rem; font-weight:700; color:var(--verde-oscuro); }
        .section-header span { font-size:.78rem; color:var(--gris-medio); }
        .table-wrap { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; font-size:.82rem; }
        thead th { padding:.65rem 1rem; text-align:left; font-size:.7rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:var(--gris-medio); background:var(--fondo); border-bottom:1px solid var(--gris-borde); white-space:nowrap; }
        tbody tr { border-bottom:1px solid var(--gris-borde); transition:background var(--transition); }
        tbody tr:last-child { border-bottom:none; }
        tbody tr:hover { background:#fafafa; }
        tbody td { padding:.75rem 1rem; vertical-align:middle; }
        .td-nombre { font-weight:600; color:var(--verde-oscuro); }
        .td-codigo { font-family:monospace; font-size:.75rem; color:var(--gris-medio); }
        .badge { display:inline-flex; align-items:center; padding:.2rem .6rem; border-radius:999px; font-size:.7rem; font-weight:600; }
        .badge-activo  { background:var(--verde-suave); color:var(--verde-medio); }
        .badge-anulado { background:#fef2f2; color:#ef4444; }
        .btn-anular { display:inline-flex; align-items:center; gap:.3rem; padding:.25rem .65rem; border-radius:var(--radio-sm); font-size:.72rem; font-weight:600; font-family:inherit; background:#fef2f2; border:1.5px solid #fecaca; color:#dc2626; cursor:pointer; transition:background var(--transition); }
        .btn-anular:hover { background:#fee2e2; }
        .btn-anular svg { width:12px; height:12px; }
        .copy-btn { background:none; border:none; cursor:pointer; color:var(--gris-medio); padding:2px 4px; border-radius:4px; }
        .copy-btn:hover { color:var(--verde-medio); background:var(--verde-suave); }
        .copy-btn svg { width:12px; height:12px; vertical-align:middle; }
        .btn-ver { display:inline-flex; align-items:center; gap:.3rem; padding:.25rem .65rem; border-radius:var(--radio-sm); font-size:.72rem; font-weight:600; font-family:inherit; background:var(--verde-suave); border:1.5px solid #b7e4c7; color:var(--verde-medio); cursor:pointer; transition:background var(--transition); text-decoration:none; }
        .btn-ver:hover { background:#b7e4c7; }
        .btn-ver svg { width:12px; height:12px; }
        .btn-copiar { display:inline-flex; align-items:center; gap:.3rem; padding:.25rem .65rem; border-radius:var(--radio-sm); font-size:.72rem; font-weight:600; font-family:inherit; background:var(--fondo); border:1.5px solid var(--gris-borde); color:var(--gris-medio); cursor:pointer; transition:background var(--transition); }
        .btn-copiar:hover { background:#e5e7eb; }
        .btn-copiar svg { width:12px; height:12px; }
        .btn-qr { display:inline-flex; align-items:center; gap:.3rem; padding:.25rem .65rem; border-radius:var(--radio-sm); font-size:.72rem; font-weight:600; font-family:inherit; background:#eff6ff; border:1.5px solid #bfdbfe; color:#1d4ed8; cursor:pointer; transition:background var(--transition); text-decoration:none; }
        .btn-qr:hover { background:#dbeafe; }
        .btn-qr svg { width:12px; height:12px; }
        .btn-imprimir { display:inline-flex; align-items:center; gap:.3rem; padding:.25rem .65rem; border-radius:var(--radio-sm); font-size:.72rem; font-weight:600; font-family:inherit; background:#f5f3ff; border:1.5px solid #c4b5fd; color:#6d28d9; cursor:pointer; transition:background var(--transition); text-decoration:none; }
        .btn-imprimir:hover { background:#ede9fe; }
        .btn-imprimir svg { width:12px; height:12px; }
        .td-acciones { display:flex; gap:.35rem; align-items:center; flex-wrap:wrap; }
        .empty-row td { text-align:center; padding:2.5rem; color:var(--gris-medio); }
        .overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.4); z-index:99; }
        @media(max-width:1024px) { .two-col { grid-template-columns:1fr; } }
        @media(max-width:768px) {
            .sidebar { transform:translateX(-100%); } .sidebar.open { transform:translateX(0); }
            .overlay.open { display:block; } .topbar { left:0; }
            .main { margin-left:0; padding:1.25rem 1rem; } .btn-menu { display:flex; }
            .admin-chip span { display:none; }
        }
    </style>
</head>
<body>
<div class="layout">
<?php require __DIR__ . '/../includes/sidebar.php'; ?>
<?php require __DIR__ . '/../includes/topbar.php'; ?>
<main class="main">

    <div class="page-header">
        <a href="<?= ADMIN_URL ?>/ediciones/index.php" class="btn-back">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            Volver
        </a>
        <h1>Emitir certificados</h1>
    </div>

    <div class="edicion-info">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        <div>
            <strong><?= htmlspecialchars($edicion['nombre_edicion'], ENT_QUOTES, 'UTF-8') ?></strong>
            &mdash; <?= htmlspecialchars($edicion['curso_nombre'], ENT_QUOTES, 'UTF-8') ?>
        </div>
        <div class="detail">
            <?= htmlspecialchars(date('d/m/Y', strtotime($edicion['fecha_inicio'])), ENT_QUOTES, 'UTF-8') ?>
            →
            <?= htmlspecialchars(date('d/m/Y', strtotime($edicion['fecha_fin'])), ENT_QUOTES, 'UTF-8') ?>
            &nbsp;·&nbsp; <?= (int)$edicion['total_horas'] ?>h
            &nbsp;·&nbsp; <?= htmlspecialchars($edicion['instructor'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    </div>

    <?php if (!$plantilla): ?>
    <div class="alert alert-warning">
        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
        <span>No hay plantilla de certificado activa para <strong><?= htmlspecialchars($edicion['curso_nombre'], ENT_QUOTES, 'UTF-8') ?></strong>.
            <a href="<?= ADMIN_URL ?>/certificados/crear.php" style="color:inherit;text-decoration:underline">Crea una plantilla primero.</a></span>
    </div>
    <?php endif; ?>

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['tipo'] === 'success' ? 'success' : 'error' ?>">
        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        <?= htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <?php if (isset($errors['general'])): ?>
    <div class="alert alert-error">
        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
        <?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <div class="two-col">

        <!-- Formulario de emisión -->
        <div class="form-card">
            <h2>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;display:inline;vertical-align:middle;margin-right:.35rem"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
                Nueva emisión
            </h2>

            <?php if (empty($elegibles)): ?>
            <div class="no-elegibles">
                No hay participantes elegibles.<br>
                <span style="font-size:.78rem">Deben tener estado <strong>Aprobado</strong> y <strong>culminó=Sí</strong> sin certificado previo.</span>
            </div>
            <?php else: ?>
            <form method="POST" action="" novalidate data-submit-once="true">
                <?= csrf_field() ?>

                <div class="field <?= isset($errors['matricula_id']) ? 'has-error' : '' ?>">
                    <label for="matricula_id">Participante <span style="color:#dc2626">*</span></label>
                    <select id="matricula_id" name="matricula_id">
                        <option value="">— Selecciona un participante —</option>
                        <?php foreach ($elegibles as $e): ?>
                        <option value="<?= (int)$e['matricula_id'] ?>"
                            <?= (string)$e['matricula_id'] === $input['matricula_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($e['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>
                            — DNI <?= htmlspecialchars($e['dni'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['matricula_id'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['matricula_id'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['fecha_emision']) ? 'has-error' : '' ?>">
                    <label for="fecha_emision">Fecha de emisión <span style="color:#dc2626">*</span></label>
                    <input type="date" id="fecha_emision" name="fecha_emision"
                           value="<?= htmlspecialchars($input['fecha_emision'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($errors['fecha_emision'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['fecha_emision'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-primary" <?= !$plantilla ? 'disabled style="opacity:.5;cursor:not-allowed"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
                    Emitir certificado
                </button>
            </form>
            <?php endif; ?>
        </div>

        <!-- Info lateral -->
        <div style="font-size:.82rem; color:var(--gris-medio); line-height:1.7; padding:.25rem 0;">
            <?php if ($plantilla): ?>
            <strong style="color:var(--verde-oscuro); display:block; margin-bottom:.5rem;">
                Plantilla: <?= htmlspecialchars($plantilla['titulo'], ENT_QUOTES, 'UTF-8') ?>
            </strong>
            <?php endif; ?>
            <strong style="color:var(--verde-oscuro); display:block; margin-bottom:.5rem;">¿Qué ocurre al emitir?</strong>
            <ol style="padding-left:1.1rem; display:flex; flex-direction:column; gap:.3rem;">
                <li>Se genera un <strong>UUID v4</strong> único como código del certificado.</li>
                <li>Se genera un <strong>código QR</strong> apuntando a la URL de verificación pública.</li>
                <li>Se registra la emisión vinculada a la matrícula.</li>
                <li>Solo participantes <strong>aprobados</strong> con <strong>culminó=Sí</strong> sin certificado previo aparecen en la lista.</li>
            </ol>
        </div>

    </div>

    <!-- Historial de emisiones -->
    <div id="emisiones" style="margin-top:2rem;">
        <div class="section">
            <div class="section-header">
                <h2>Certificados emitidos en esta edición</h2>
                <span><?= count($emisiones) ?> emisión<?= count($emisiones) !== 1 ? 'es' : '' ?></span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Participante</th>
                            <th>DNI</th>
                            <th>Fecha emisión</th>
                            <th>Código único</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($emisiones)): ?>
                        <tr class="empty-row"><td colspan="6">No se han emitido certificados en esta edición aún.</td></tr>
                    <?php else: ?>
                        <?php foreach ($emisiones as $e): ?>
                        <tr>
                            <td class="td-nombre"><?= htmlspecialchars($e['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="font-family:monospace;font-size:.78rem"><?= htmlspecialchars($e['dni'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(date('d/m/Y', strtotime($e['fecha_emision'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="td-codigo">
                                <?= htmlspecialchars(substr($e['codigo_unico'], 0, 8), ENT_QUOTES, 'UTF-8') ?>…
                                <button class="copy-btn" onclick="copyCode('<?= htmlspecialchars($e['codigo_unico'], ENT_QUOTES, 'UTF-8') ?>', this)" title="Copiar código">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                                </button>
                            </td>
                            <td>
                                <?php if ($e['anulado']): ?>
                                    <span class="badge badge-anulado" title="<?= htmlspecialchars(isset($e['anulado_motivo']) ? $e['anulado_motivo'] : '', ENT_QUOTES, 'UTF-8') ?>">Anulado</span>
                                <?php else: ?>
                                    <span class="badge badge-activo">Activo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$e['anulado']): ?>
                                <div class="td-acciones">
                                    <a href="<?= VERIFY_URL ?>/?code=<?= htmlspecialchars($e['codigo_unico'], ENT_QUOTES, 'UTF-8') ?>"
                                       target="_blank" rel="noopener noreferrer" class="btn-ver">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        Ver
                                    </a>
                                    <a href="<?= ADMIN_URL ?>/certificados/preview.php?code=<?= htmlspecialchars($e['codigo_unico'], ENT_QUOTES, 'UTF-8') ?>&edicion_id=<?= $edicion_id ?>"
                                       target="_blank" rel="noopener" class="btn-imprimir">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                        Imprimir
                                    </a>
                                    <button class="btn-copiar" onclick="copyVerifyLink('<?= htmlspecialchars($e['codigo_unico'], ENT_QUOTES, 'UTF-8') ?>', this)">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>
                                        Copiar link
                                    </button>
                                    <a href="<?= BASE_URL ?>/assets/img/qr/<?= htmlspecialchars($e['codigo_unico'], ENT_QUOTES, 'UTF-8') ?>.png"
                                       download="qr-<?= htmlspecialchars($e['codigo_unico'], ENT_QUOTES, 'UTF-8') ?>.png"
                                       class="btn-qr">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h.01M14 18h.01M18 14h.01M18 18h.01M14 21v-3M18 21v-3M21 14h-3M21 18h-3"/></svg>
                                        Descargar QR
                                    </a>
                                    <a href="<?= ADMIN_URL ?>/certificados/anular.php?id=<?= (int)$e['id'] ?>&edicion_id=<?= $edicion_id ?>">
                                        <button class="btn-anular">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                                            Anular
                                        </button>
                                    </a>
                                </div>
                                <?php else: ?>
                                <span style="font-size:.75rem; color:var(--gris-medio)">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</main>
</div>
<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('open');
}
function copyCode(code, btn) {
    navigator.clipboard.writeText(code).then(function() {
        btn.style.color = 'var(--verde-medio)';
        setTimeout(function() { btn.style.color = ''; }, 1500);
    });
}
function copyVerifyLink(code, btn) {
    var url = '<?= VERIFY_URL ?>/?code=' + code;
    navigator.clipboard.writeText(url).then(function() {
        var orig = btn.innerHTML;
        btn.textContent = '¡Copiado!';
        btn.style.color = 'var(--verde-medio)';
        setTimeout(function() { btn.innerHTML = orig; btn.style.color = ''; }, 2000);
    });
}
</script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
