<?php
/**
 * admin/matriculas/crear.php
 * Matricular un participante en una edición.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../../core/auth.php';
require_login();

$ediciones = DB::fetchAll(
    "SELECT e.id, e.nombre_edicion, cu.nombre AS curso_nombre
       FROM ediciones e JOIN cursos cu ON cu.id = e.curso_id
      WHERE e.activo = 1
      ORDER BY e.fecha_inicio DESC"
);

$participantes = DB::fetchAll(
    "SELECT id, nombre_completo, dni FROM participantes ORDER BY nombre_completo ASC"
);

$errors = [];
$input  = [
    'edicion_id'      => filter_var(isset($_GET['edicion_id']) ? $_GET['edicion_id'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: '',
    'participante_id' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $input['edicion_id']      = trim(isset($_POST['edicion_id'])      ? $_POST['edicion_id']      : '');
    $input['participante_id'] = trim(isset($_POST['participante_id']) ? $_POST['participante_id'] : '');

    $edicion_id = filter_var($input['edicion_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$edicion_id)
        $errors['edicion_id'] = 'Selecciona una edición.';
    else {
        $ed_ok = DB::fetchOne("SELECT id FROM ediciones WHERE id = :id LIMIT 1", [':id' => $edicion_id]);
        if (!$ed_ok) $errors['edicion_id'] = 'Edición no válida.';
    }

    $part_id = filter_var($input['participante_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$part_id)
        $errors['participante_id'] = 'Selecciona un participante.';
    else {
        $p_ok = DB::fetchOne("SELECT id FROM participantes WHERE id = :id LIMIT 1", [':id' => $part_id]);
        if (!$p_ok) $errors['participante_id'] = 'Participante no válido.';
    }

    // Verificar que no esté ya matriculado en esa edición
    if (empty($errors)) {
        $ya = DB::fetchOne(
            "SELECT id FROM matriculas WHERE edicion_id = :eid AND participante_id = :pid LIMIT 1",
            [':eid' => $edicion_id, ':pid' => $part_id]
        );
        if ($ya)
            $errors['participante_id'] = 'Este participante ya está matriculado en esa edición.';
    }

    if (empty($errors)) {
        DB::query(
            "INSERT INTO matriculas (edicion_id, participante_id, estado) VALUES (:eid, :pid, 'en_curso')",
            [':eid' => (int)$edicion_id, ':pid' => (int)$part_id]
        );

        $_SESSION['flash'] = ['msg' => 'Matrícula registrada exitosamente.', 'tipo' => 'success'];
        header('Location: ' . ADMIN_URL . '/matriculas/index.php?edicion_id=' . (int)$edicion_id);
        exit;
    }
}

$page_title   = 'Nueva matrícula';
$active_nav   = 'matriculas';
$admin_nombre = htmlspecialchars($_SESSION['admin_user'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva matrícula — Panel Academy</title>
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
        .btn-back { display:inline-flex; align-items:center; gap:.4rem; padding:.5rem .875rem; background:var(--blanco); border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.82rem; font-weight:500; color:var(--gris-medio); transition:background var(--transition),color var(--transition); }
        .btn-back:hover { background:var(--fondo); color:var(--gris-texto); }
        .btn-back svg { width:15px; height:15px; }
        .page-header h1 { font-size:1.35rem; font-weight:700; color:var(--verde-oscuro); }
        .form-card { background:var(--blanco); border-radius:var(--radio); border:1px solid var(--gris-borde); box-shadow:var(--sombra); padding:2rem; max-width:620px; }
        .field { display:flex; flex-direction:column; gap:.4rem; margin-bottom:1.25rem; }
        .field label { font-size:.82rem; font-weight:600; color:var(--gris-texto); }
        .field select {
            padding:.65rem .875rem; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm);
            font-size:.9rem; font-family:inherit; color:var(--gris-texto); background:var(--blanco);
            transition:border-color var(--transition),box-shadow var(--transition); outline:none;
        }
        .field select:focus { border-color:var(--verde-claro); box-shadow:0 0 0 3px rgba(64,145,108,.12); }
        .field.has-error select { border-color:#f87171; }
        .error-msg { font-size:.75rem; color:#dc2626; margin-top:.1rem; }
        .info-box { background:var(--verde-suave); border:1px solid #b7e4c7; border-radius:var(--radio-sm); padding:.85rem 1rem; font-size:.82rem; color:var(--verde-oscuro); margin-bottom:1.5rem; line-height:1.6; }
        .form-actions { display:flex; align-items:center; gap:.75rem; padding-top:1.5rem; border-top:1px solid var(--gris-borde); }
        .btn-primary { display:inline-flex; align-items:center; gap:.45rem; padding:.65rem 1.35rem; background:linear-gradient(135deg,var(--verde-medio),var(--verde-claro)); color:#fff; border:none; border-radius:var(--radio-sm); font-size:.875rem; font-weight:600; font-family:inherit; cursor:pointer; transition:opacity var(--transition),transform var(--transition); box-shadow:0 2px 8px rgba(45,106,79,.3); }
        .btn-primary:hover { opacity:.9; transform:translateY(-1px); }
        .btn-cancel { display:inline-flex; align-items:center; padding:.65rem 1.1rem; background:none; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.875rem; font-weight:500; font-family:inherit; color:var(--gris-medio); cursor:pointer; transition:background var(--transition); }
        .btn-cancel:hover { background:var(--fondo); }
        .overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.4); z-index:99; }
        @media(max-width:768px) {
            .sidebar { transform:translateX(-100%); } .sidebar.open { transform:translateX(0); }
            .overlay.open { display:block; } .topbar { left:0; }
            .main { margin-left:0; padding:1.25rem 1rem; } .btn-menu { display:flex; }
            .admin-chip span { display:none; } .form-card { padding:1.25rem; }
        }
    </style>
</head>
<body>
<div class="layout">
<?php require __DIR__ . '/../includes/sidebar.php'; ?>
<?php require __DIR__ . '/../includes/topbar.php'; ?>
<main class="main">

    <div class="page-header">
        <a href="<?= ADMIN_URL ?>/matriculas/index.php" class="btn-back">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            Volver
        </a>
        <h1>Nueva matrícula</h1>
    </div>

    <div class="form-card">
        <div class="info-box">
            El participante se matriculará con estado <strong>En curso</strong>. Luego podrás actualizar su nota, estado y si culminó el curso.
        </div>

        <form method="POST" action="" novalidate data-submit-once="true">
            <?= csrf_field() ?>

            <div class="field <?= isset($errors['edicion_id']) ? 'has-error' : '' ?>">
                <label for="edicion_id">Edición <span style="color:#dc2626">*</span></label>
                <select id="edicion_id" name="edicion_id">
                    <option value="">— Selecciona una edición activa —</option>
                    <?php foreach ($ediciones as $e): ?>
                    <option value="<?= (int)$e['id'] ?>"
                        <?= (string)$e['id'] === (string)$input['edicion_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($e['nombre_edicion'] . ' — ' . $e['curso_nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['edicion_id'])): ?>
                    <span class="error-msg"><?= htmlspecialchars($errors['edicion_id'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="field <?= isset($errors['participante_id']) ? 'has-error' : '' ?>">
                <label for="participante_id">Participante <span style="color:#dc2626">*</span></label>
                <select id="participante_id" name="participante_id">
                    <option value="">— Selecciona un participante —</option>
                    <?php foreach ($participantes as $p): ?>
                    <option value="<?= (int)$p['id'] ?>"
                        <?= (string)$p['id'] === $input['participante_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>
                        — DNI <?= htmlspecialchars($p['dni'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['participante_id'])): ?>
                    <span class="error-msg"><?= htmlspecialchars($errors['participante_id'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Registrar matrícula</button>
                <a href="<?= ADMIN_URL ?>/matriculas/index.php"><button type="button" class="btn-cancel">Cancelar</button></a>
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
