<?php
/**
 * admin/certificados/anular.php
 * Anula una emisión de certificado con motivo obligatorio.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../../core/auth.php';
require_once __DIR__ . '/../../../core/qr.php';
require_login();

$cp_id      = filter_var(isset($_GET['id'])         ? $_GET['id']         : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$edicion_id = filter_var(isset($_GET['edicion_id']) ? $_GET['edicion_id'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (!$cp_id || !$edicion_id) {
    header('Location: ' . ADMIN_URL . '/ediciones/index.php');
    exit;
}

// Cargar emisión (join a través de matriculas)
$emision = DB::fetchOne(
    "SELECT cp.id, cp.codigo_unico, cp.anulado, cp.fecha_emision,
            p.nombre_completo, p.dni,
            c.titulo AS cert_titulo,
            cu.nombre AS curso_nombre,
            e.nombre_edicion
       FROM certificado_participante cp
       JOIN matriculas    m  ON m.id  = cp.matricula_id
       JOIN participantes p  ON p.id  = m.participante_id
       JOIN certificados  c  ON c.id  = cp.certificado_id
       JOIN cursos        cu ON cu.id = c.curso_id
       JOIN ediciones     e  ON e.id  = m.edicion_id
      WHERE cp.id = :id AND m.edicion_id = :eid
      LIMIT 1",
    [':id' => $cp_id, ':eid' => $edicion_id]
);

if (!$emision) {
    $_SESSION['flash'] = ['msg' => 'Emisión no encontrada.', 'tipo' => 'error'];
    header('Location: ' . ADMIN_URL . '/ediciones/index.php');
    exit;
}

if ($emision['anulado']) {
    $_SESSION['flash'] = ['msg' => 'Este certificado ya fue anulado anteriormente.', 'tipo' => 'error'];
    header('Location: ' . ADMIN_URL . '/certificados/emitir.php?edicion_id=' . $edicion_id . '#emisiones');
    exit;
}

$error  = '';
$motivo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $motivo = trim(isset($_POST['motivo']) ? $_POST['motivo'] : '');

    if ($motivo === '') {
        $error = 'Debes ingresar el motivo de anulación.';
    } elseif (mb_strlen($motivo) > 255) {
        $error = 'El motivo no puede superar 255 caracteres.';
    }

    if ($error === '') {
        DB::query(
            "UPDATE certificado_participante
                SET anulado        = 1,
                    anulado_motivo = :motivo,
                    anulado_at     = NOW()
              WHERE id = :id",
            [':motivo' => $motivo, ':id' => $cp_id]
        );

        try {
            eliminar_qr($emision['codigo_unico']);
        } catch (\Exception $e) {
            // No crítico
        }

        $_SESSION['flash'] = [
            'msg'  => 'Certificado de ' . $emision['nombre_completo'] . ' anulado correctamente.',
            'tipo' => 'success',
        ];
        header('Location: ' . ADMIN_URL . '/certificados/emitir.php?edicion_id=' . $edicion_id . '#emisiones');
        exit;
    }
}

$page_title   = 'Anular certificado';
$active_nav   = 'certificados';
$admin_nombre = htmlspecialchars($_SESSION['admin_user'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anular certificado — Panel Academy</title>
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
        .page-header { display:flex; align-items:center; gap:.75rem; margin-bottom:1.75rem; }
        .btn-back { display:inline-flex; align-items:center; gap:.4rem; padding:.5rem .875rem; background:var(--blanco); border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.82rem; font-weight:500; color:var(--gris-medio); transition:background var(--transition); }
        .btn-back:hover { background:var(--fondo); }
        .btn-back svg { width:15px; height:15px; }
        .page-header h1 { font-size:1.35rem; font-weight:700; color:var(--verde-oscuro); }
        .confirm-card { background:var(--blanco); border-radius:var(--radio); border:1.5px solid #fecaca; box-shadow:var(--sombra); padding:2rem; max-width:560px; }
        .confirm-header { display:flex; align-items:center; gap:.75rem; margin-bottom:1.5rem; padding-bottom:1.25rem; border-bottom:1px solid var(--gris-borde); }
        .confirm-icon { width:44px; height:44px; border-radius:50%; background:#fef2f2; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
        .confirm-icon svg { width:22px; height:22px; color:#dc2626; }
        .confirm-header h2 { font-size:1rem; font-weight:700; color:#b91c1c; margin-bottom:.2rem; }
        .confirm-header p { font-size:.82rem; color:var(--gris-medio); }
        .cert-detail { background:var(--fondo); border-radius:var(--radio-sm); padding:1rem 1.1rem; margin-bottom:1.5rem; font-size:.85rem; line-height:1.8; }
        .cert-detail strong { color:var(--verde-oscuro); }
        .cert-detail .code { font-family:monospace; font-size:.78rem; color:var(--gris-medio); }
        .alert-error { padding:.8rem 1rem; border-radius:var(--radio-sm); font-size:.85rem; margin-bottom:1.25rem; display:flex; align-items:center; gap:.6rem; background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; }
        .alert-error svg { width:16px; height:16px; flex-shrink:0; }
        .field { display:flex; flex-direction:column; gap:.4rem; margin-bottom:1.25rem; }
        .field label { font-size:.82rem; font-weight:600; color:var(--gris-texto); }
        .field textarea { padding:.65rem .875rem; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.875rem; font-family:inherit; color:var(--gris-texto); background:var(--blanco); transition:border-color var(--transition); outline:none; resize:vertical; min-height:90px; }
        .field textarea:focus { border-color:#f87171; box-shadow:0 0 0 3px rgba(220,38,38,.1); }
        .field.has-error textarea { border-color:#f87171; }
        .error-msg { font-size:.75rem; color:#dc2626; }
        .form-actions { display:flex; align-items:center; gap:.75rem; }
        .btn-danger { display:inline-flex; align-items:center; gap:.45rem; padding:.65rem 1.35rem; background:linear-gradient(135deg,#dc2626,#ef4444); color:#fff; border:none; border-radius:var(--radio-sm); font-size:.875rem; font-weight:600; font-family:inherit; cursor:pointer; transition:opacity var(--transition); box-shadow:0 2px 8px rgba(220,38,38,.3); }
        .btn-danger:hover { opacity:.88; }
        .btn-cancel { display:inline-flex; align-items:center; padding:.65rem 1.1rem; background:none; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.875rem; font-weight:500; font-family:inherit; color:var(--gris-medio); cursor:pointer; transition:background var(--transition); }
        .btn-cancel:hover { background:var(--fondo); }
        .overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.4); z-index:99; }
        @media(max-width:768px) {
            .sidebar { transform:translateX(-100%); } .sidebar.open { transform:translateX(0); }
            .overlay.open { display:block; } .topbar { left:0; }
            .main { margin-left:0; padding:1.25rem 1rem; } .btn-menu { display:flex; }
            .admin-chip span { display:none; } .confirm-card { padding:1.25rem; }
        }
    </style>
</head>
<body>
<div class="layout">
<?php require __DIR__ . '/../includes/sidebar.php'; ?>
<?php require __DIR__ . '/../includes/topbar.php'; ?>
<main class="main">

    <div class="page-header">
        <a href="<?= ADMIN_URL ?>/certificados/emitir.php?edicion_id=<?= $edicion_id ?>#emisiones" class="btn-back">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            Volver
        </a>
        <h1>Anular certificado</h1>
    </div>

    <div class="confirm-card">
        <div class="confirm-header">
            <div class="confirm-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </div>
            <div>
                <h2>¿Anular este certificado?</h2>
                <p>Esta acción no se puede deshacer.</p>
            </div>
        </div>

        <div class="cert-detail">
            <strong>Participante:</strong> <?= htmlspecialchars($emision['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>
            — DNI <?= htmlspecialchars($emision['dni'], ENT_QUOTES, 'UTF-8') ?><br>
            <strong>Certificado:</strong> <?= htmlspecialchars($emision['cert_titulo'], ENT_QUOTES, 'UTF-8') ?><br>
            <strong>Edición:</strong> <?= htmlspecialchars($emision['nombre_edicion'], ENT_QUOTES, 'UTF-8') ?><br>
            <strong>Curso:</strong> <?= htmlspecialchars($emision['curso_nombre'], ENT_QUOTES, 'UTF-8') ?><br>
            <strong>Fecha emisión:</strong> <?= htmlspecialchars(date('d/m/Y', strtotime($emision['fecha_emision'])), ENT_QUOTES, 'UTF-8') ?><br>
            <span class="code">Código: <?= htmlspecialchars($emision['codigo_unico'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <?php if ($error !== ''): ?>
        <div class="alert-error">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="" novalidate data-submit-once="true">
            <?= csrf_field() ?>

            <div class="field <?= $error !== '' ? 'has-error' : '' ?>">
                <label for="motivo">Motivo de anulación <span style="color:#dc2626">*</span></label>
                <textarea id="motivo" name="motivo"
                          placeholder="Explica brevemente el motivo de anulación..."><?= htmlspecialchars($motivo, ENT_QUOTES, 'UTF-8') ?></textarea>
                <?php if ($error !== ''): ?>
                    <span class="error-msg"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-danger">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    Confirmar anulación
                </button>
                <a href="<?= ADMIN_URL ?>/certificados/emitir.php?edicion_id=<?= $edicion_id ?>#emisiones">
                    <button type="button" class="btn-cancel">Cancelar</button>
                </a>
            </div>
        </form>
    </div>

</main>
</div>
<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('open');
}
</script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
