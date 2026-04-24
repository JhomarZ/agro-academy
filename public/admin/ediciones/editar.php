<?php
/**
 * admin/ediciones/editar.php
 * Formulario para editar una edición existente.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../../core/auth.php';
require_login();

$id = filter_var(isset($_GET['id']) ? $_GET['id'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    header('Location: ' . ADMIN_URL . '/ediciones/index.php');
    exit;
}

$edicion = DB::fetchOne(
    "SELECT id, curso_id, nombre_edicion, fecha_inicio, fecha_fin, total_horas, instructor, activo
       FROM ediciones WHERE id = :id LIMIT 1",
    [':id' => $id]
);

if (!$edicion) {
    $_SESSION['flash'] = ['msg' => 'Edición no encontrada.', 'tipo' => 'error'];
    header('Location: ' . ADMIN_URL . '/ediciones/index.php');
    exit;
}

$cursos = DB::fetchAll("SELECT id, nombre FROM cursos WHERE activo = 1 ORDER BY nombre ASC");

$errors = [];
$input  = [
    'curso_id'       => (string)$edicion['curso_id'],
    'nombre_edicion' => $edicion['nombre_edicion'],
    'fecha_inicio'   => $edicion['fecha_inicio'],
    'fecha_fin'      => $edicion['fecha_fin'],
    'total_horas'    => (string)$edicion['total_horas'],
    'instructor'     => $edicion['instructor'],
    'activo'         => (string)$edicion['activo'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $input['curso_id']       = trim(isset($_POST['curso_id'])       ? $_POST['curso_id']       : '');
    $input['nombre_edicion'] = trim(isset($_POST['nombre_edicion']) ? $_POST['nombre_edicion'] : '');
    $input['fecha_inicio']   = trim(isset($_POST['fecha_inicio'])   ? $_POST['fecha_inicio']   : '');
    $input['fecha_fin']      = trim(isset($_POST['fecha_fin'])      ? $_POST['fecha_fin']      : '');
    $input['total_horas']    = trim(isset($_POST['total_horas'])    ? $_POST['total_horas']    : '');
    $input['instructor']     = trim(isset($_POST['instructor'])     ? $_POST['instructor']     : '');
    $input['activo']         = isset($_POST['activo']) ? '1' : '0';

    $curso_id = filter_var($input['curso_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$curso_id)
        $errors['curso_id'] = 'Selecciona un curso.';

    if ($input['nombre_edicion'] === '')
        $errors['nombre_edicion'] = 'El nombre de la edición es obligatorio.';
    elseif (mb_strlen($input['nombre_edicion']) > 200)
        $errors['nombre_edicion'] = 'Máximo 200 caracteres.';

    if ($input['instructor'] === '')
        $errors['instructor'] = 'El instructor es obligatorio.';
    elseif (mb_strlen($input['instructor']) > 150)
        $errors['instructor'] = 'Máximo 150 caracteres.';

    if ($input['fecha_inicio'] === '')
        $errors['fecha_inicio'] = 'La fecha de inicio es obligatoria.';
    elseif (!strtotime($input['fecha_inicio']))
        $errors['fecha_inicio'] = 'Fecha inválida.';

    if ($input['fecha_fin'] === '')
        $errors['fecha_fin'] = 'La fecha de fin es obligatoria.';
    elseif (!strtotime($input['fecha_fin']))
        $errors['fecha_fin'] = 'Fecha inválida.';
    elseif (!isset($errors['fecha_inicio']) && strtotime($input['fecha_fin']) < strtotime($input['fecha_inicio']))
        $errors['fecha_fin'] = 'La fecha de fin no puede ser anterior a la de inicio.';

    $horas = filter_var($input['total_horas'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($horas === false)
        $errors['total_horas'] = 'Las horas deben ser un número entero mayor a 0.';

    if (empty($errors)) {
        DB::query(
            "UPDATE ediciones
                SET curso_id      = :cid,
                    nombre_edicion= :nombre,
                    fecha_inicio  = :fi,
                    fecha_fin     = :ff,
                    total_horas   = :horas,
                    instructor    = :instructor,
                    activo        = :activo
              WHERE id = :id",
            [
                ':cid'        => (int)$curso_id,
                ':nombre'     => $input['nombre_edicion'],
                ':fi'         => $input['fecha_inicio'],
                ':ff'         => $input['fecha_fin'],
                ':horas'      => (int)$horas,
                ':instructor' => $input['instructor'],
                ':activo'     => (int)$input['activo'],
                ':id'         => $id,
            ]
        );

        $_SESSION['flash'] = ['msg' => 'Edición actualizada correctamente.', 'tipo' => 'success'];
        header('Location: ' . ADMIN_URL . '/ediciones/index.php');
        exit;
    }
}

$page_title   = 'Editar edición';
$active_nav   = 'ediciones';
$admin_nombre = htmlspecialchars($_SESSION['admin_user'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar edición — Panel Academy</title>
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
        .page-header-id { font-size:.8rem; color:var(--gris-medio); background:var(--fondo); border:1px solid var(--gris-borde); padding:.25rem .65rem; border-radius:999px; }
        .form-card { background:var(--blanco); border-radius:var(--radio); border:1px solid var(--gris-borde); box-shadow:var(--sombra); padding:2rem; max-width:720px; }
        .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.25rem 1.5rem; }
        .form-grid .full { grid-column:1/-1; }
        .field { display:flex; flex-direction:column; gap:.4rem; }
        .field label { font-size:.82rem; font-weight:600; color:var(--gris-texto); }
        .field input, .field select {
            padding:.65rem .875rem; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm);
            font-size:.9rem; font-family:inherit; color:var(--gris-texto); background:var(--blanco);
            transition:border-color var(--transition),box-shadow var(--transition); outline:none;
        }
        .field input:focus, .field select:focus { border-color:var(--verde-claro); box-shadow:0 0 0 3px rgba(64,145,108,.12); }
        .field.has-error input, .field.has-error select { border-color:#f87171; }
        .error-msg { font-size:.75rem; color:#dc2626; margin-top:.1rem; }
        .toggle-wrap { display:flex; align-items:center; gap:.75rem; padding:.65rem 0; }
        .toggle { position:relative; width:44px; height:24px; flex-shrink:0; }
        .toggle input { opacity:0; width:0; height:0; }
        .toggle-slider { position:absolute; cursor:pointer; inset:0; background:var(--gris-borde); border-radius:999px; transition:background .2s; }
        .toggle-slider::before { content:''; position:absolute; width:18px; height:18px; left:3px; bottom:3px; background:#fff; border-radius:50%; transition:transform .2s; }
        .toggle input:checked + .toggle-slider { background:var(--verde-claro); }
        .toggle input:checked + .toggle-slider::before { transform:translateX(20px); }
        .toggle-label { font-size:.85rem; font-weight:500; color:var(--gris-texto); }
        .form-actions { display:flex; align-items:center; gap:.75rem; margin-top:1.75rem; padding-top:1.5rem; border-top:1px solid var(--gris-borde); }
        .btn-primary { display:inline-flex; align-items:center; gap:.45rem; padding:.65rem 1.35rem; background:linear-gradient(135deg,var(--verde-medio),var(--verde-claro)); color:#fff; border:none; border-radius:var(--radio-sm); font-size:.875rem; font-weight:600; font-family:inherit; cursor:pointer; transition:opacity var(--transition),transform var(--transition); box-shadow:0 2px 8px rgba(45,106,79,.3); }
        .btn-primary:hover { opacity:.9; transform:translateY(-1px); }
        .btn-cancel { display:inline-flex; align-items:center; padding:.65rem 1.1rem; background:none; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.875rem; font-weight:500; font-family:inherit; color:var(--gris-medio); cursor:pointer; transition:background var(--transition); }
        .btn-cancel:hover { background:var(--fondo); }
        .overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.4); z-index:99; }
        @media(max-width:768px) {
            .sidebar { transform:translateX(-100%); } .sidebar.open { transform:translateX(0); }
            .overlay.open { display:block; } .topbar { left:0; }
            .main { margin-left:0; padding:1.25rem 1rem; } .btn-menu { display:flex; }
            .admin-chip span { display:none; } .form-grid { grid-template-columns:1fr; } .form-card { padding:1.25rem; }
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
        <h1>Editar edición</h1>
        <span class="page-header-id">#<?= $id ?></span>
    </div>

    <div class="form-card">
        <form method="POST" action="" novalidate data-submit-once="true">
            <?= csrf_field() ?>

            <div class="form-grid">

                <div class="field full <?= isset($errors['curso_id']) ? 'has-error' : '' ?>">
                    <label for="curso_id">Curso <span style="color:#dc2626">*</span></label>
                    <select id="curso_id" name="curso_id">
                        <option value="">— Selecciona un curso activo —</option>
                        <?php foreach ($cursos as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"
                            <?= (string)$c['id'] === $input['curso_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['curso_id'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['curso_id'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field full <?= isset($errors['nombre_edicion']) ? 'has-error' : '' ?>">
                    <label for="nombre_edicion">Nombre de la edición <span style="color:#dc2626">*</span></label>
                    <input type="text" id="nombre_edicion" name="nombre_edicion"
                           value="<?= htmlspecialchars($input['nombre_edicion'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="200">
                    <?php if (isset($errors['nombre_edicion'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['nombre_edicion'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['fecha_inicio']) ? 'has-error' : '' ?>">
                    <label for="fecha_inicio">Fecha de inicio <span style="color:#dc2626">*</span></label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio"
                           value="<?= htmlspecialchars($input['fecha_inicio'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($errors['fecha_inicio'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['fecha_inicio'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['fecha_fin']) ? 'has-error' : '' ?>">
                    <label for="fecha_fin">Fecha de fin <span style="color:#dc2626">*</span></label>
                    <input type="date" id="fecha_fin" name="fecha_fin"
                           value="<?= htmlspecialchars($input['fecha_fin'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($errors['fecha_fin'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['fecha_fin'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['total_horas']) ? 'has-error' : '' ?>">
                    <label for="total_horas">Total de horas <span style="color:#dc2626">*</span></label>
                    <input type="number" id="total_horas" name="total_horas" min="1"
                           value="<?= htmlspecialchars($input['total_horas'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($errors['total_horas'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['total_horas'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['instructor']) ? 'has-error' : '' ?>">
                    <label for="instructor">Instructor <span style="color:#dc2626">*</span></label>
                    <input type="text" id="instructor" name="instructor"
                           value="<?= htmlspecialchars($input['instructor'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="150">
                    <?php if (isset($errors['instructor'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['instructor'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field full">
                    <label>Estado</label>
                    <div class="toggle-wrap">
                        <label class="toggle">
                            <input type="checkbox" name="activo" value="1" <?= $input['activo'] === '1' ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                        <span class="toggle-label">Edición activa</span>
                    </div>
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Guardar cambios</button>
                <a href="<?= ADMIN_URL ?>/ediciones/index.php"><button type="button" class="btn-cancel">Cancelar</button></a>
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
