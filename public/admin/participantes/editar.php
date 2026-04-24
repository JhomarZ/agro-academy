<?php
/**
 * admin/participantes/editar.php
 * Formulario para editar un participante existente.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../../core/auth.php';
require_login();

// Validar ID
$id = filter_var(isset($_GET['id']) ? $_GET['id'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    header('Location: ' . ADMIN_URL . '/participantes/index.php');
    exit;
}

// Cargar participante
$participante = DB::fetchOne(
    "SELECT id, nombre_completo, dni, profesion, empresa,
            fecha_nacimiento, direccion, email, telefono
       FROM participantes WHERE id = :id LIMIT 1",
    [':id' => $id]
);

if (!$participante) {
    $_SESSION['flash'] = ['msg' => 'Participante no encontrado.', 'tipo' => 'error'];
    header('Location: ' . ADMIN_URL . '/participantes/index.php');
    exit;
}

$errors = [];
$input  = [
    'nombre_completo'  => $participante['nombre_completo'],
    'dni'              => $participante['dni'],
    'profesion'        => isset($participante['profesion'])        ? $participante['profesion']        : '',
    'empresa'          => isset($participante['empresa'])          ? $participante['empresa']          : '',
    'fecha_nacimiento' => isset($participante['fecha_nacimiento']) ? $participante['fecha_nacimiento'] : '',
    'direccion'        => isset($participante['direccion'])        ? $participante['direccion']        : '',
    'email'            => isset($participante['email'])            ? $participante['email']            : '',
    'telefono'         => isset($participante['telefono'])         ? $participante['telefono']         : '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    foreach ($input as $k => $_) {
        $input[$k] = trim(isset($_POST[$k]) ? $_POST[$k] : '');
    }

    // ── Validación ────────────────────────────────────────────────────────────
    if ($input['nombre_completo'] === '')
        $errors['nombre_completo'] = 'El nombre completo es obligatorio.';
    elseif (mb_strlen($input['nombre_completo']) > 200)
        $errors['nombre_completo'] = 'Máximo 200 caracteres.';

    if ($input['dni'] === '')
        $errors['dni'] = 'El DNI es obligatorio.';
    elseif (!preg_match('/^[A-Za-z0-9]{6,20}$/', $input['dni']))
        $errors['dni'] = 'El DNI debe tener entre 6 y 20 caracteres alfanuméricos.';
    else {
        // Verificar unicidad excluyendo el propio registro
        $existe = DB::fetchOne(
            "SELECT id FROM participantes WHERE dni = :dni AND id != :id LIMIT 1",
            [':dni' => strtoupper($input['dni']), ':id' => $id]
        );
        if ($existe)
            $errors['dni'] = 'Ya existe otro participante con ese DNI.';
    }

    if ($input['email'] !== '') {
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL))
            $errors['email'] = 'El correo electrónico no es válido.';
        elseif (mb_strlen($input['email']) > 100)
            $errors['email'] = 'Máximo 100 caracteres.';
    }

    if ($input['fecha_nacimiento'] !== '' && !strtotime($input['fecha_nacimiento']))
        $errors['fecha_nacimiento'] = 'Fecha de nacimiento inválida.';

    if ($input['telefono'] !== '' && mb_strlen($input['telefono']) > 20)
        $errors['telefono'] = 'Máximo 20 caracteres.';

    if ($input['profesion'] !== '' && mb_strlen($input['profesion']) > 150)
        $errors['profesion'] = 'Máximo 150 caracteres.';

    if ($input['empresa'] !== '' && mb_strlen($input['empresa']) > 150)
        $errors['empresa'] = 'Máximo 150 caracteres.';

    // ── Actualizar ────────────────────────────────────────────────────────────
    if (empty($errors)) {
        DB::query(
            "UPDATE participantes
                SET nombre_completo  = :nombre,
                    dni              = :dni,
                    profesion        = :profesion,
                    empresa          = :empresa,
                    fecha_nacimiento = :fnac,
                    direccion        = :dir,
                    email            = :email,
                    telefono         = :tel
              WHERE id = :id",
            [
                ':nombre'    => $input['nombre_completo'],
                ':dni'       => strtoupper($input['dni']),
                ':profesion' => $input['profesion']        ?: null,
                ':empresa'   => $input['empresa']          ?: null,
                ':fnac'      => $input['fecha_nacimiento'] ?: null,
                ':dir'       => $input['direccion']        ?: null,
                ':email'     => $input['email']            ?: null,
                ':tel'       => $input['telefono']         ?: null,
                ':id'        => $id,
            ]
        );

        $_SESSION['flash'] = ['msg' => 'Participante actualizado correctamente.', 'tipo' => 'success'];
        header('Location: ' . ADMIN_URL . '/participantes/index.php');
        exit;
    }
}

$page_title   = 'Editar participante';
$active_nav   = 'participantes';
$admin_nombre = htmlspecialchars($_SESSION['admin_user'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar participante — Panel Academy</title>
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
        .page-header-id { font-size:.8rem; color:var(--gris-medio); background:var(--fondo); border:1px solid var(--gris-borde); padding:.25rem .65rem; border-radius:999px; }

        .form-card { background:var(--blanco); border-radius:var(--radio); border:1px solid var(--gris-borde); box-shadow:var(--sombra); padding:2rem; max-width:760px; }
        .form-section-title { font-size:.8rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--verde-medio); margin-bottom:1rem; padding-bottom:.5rem; border-bottom:1px solid var(--gris-borde); }
        .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.1rem 1.5rem; margin-bottom:1.5rem; }
        .form-grid .full { grid-column:1 / -1; }

        .field { display:flex; flex-direction:column; gap:.35rem; }
        .field label { font-size:.82rem; font-weight:600; color:var(--gris-texto); }
        .opt { font-weight:400; color:var(--gris-medio); font-size:.75rem; }
        .field input {
            padding:.65rem .875rem; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm);
            font-size:.9rem; font-family:inherit; color:var(--gris-texto); background:var(--blanco);
            transition:border-color var(--transition),box-shadow var(--transition); outline:none;
        }
        .field input:focus { border-color:var(--verde-claro); box-shadow:0 0 0 3px rgba(64,145,108,.12); }
        .field.has-error input { border-color:#f87171; }
        .error-msg { font-size:.75rem; color:#dc2626; }

        .form-actions { display:flex; align-items:center; gap:.75rem; padding-top:1.5rem; border-top:1px solid var(--gris-borde); }
        .btn-primary { display:inline-flex; align-items:center; gap:.45rem; padding:.65rem 1.35rem; background:linear-gradient(135deg,var(--verde-medio),var(--verde-claro)); color:#fff; border:none; border-radius:var(--radio-sm); font-size:.875rem; font-weight:600; font-family:inherit; cursor:pointer; transition:opacity var(--transition),transform var(--transition); box-shadow:0 2px 8px rgba(45,106,79,.3); }
        .btn-primary:hover { opacity:.9; transform:translateY(-1px); }
        .btn-cancel { display:inline-flex; align-items:center; padding:.65rem 1.1rem; background:none; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.875rem; font-weight:500; font-family:inherit; color:var(--gris-medio); cursor:pointer; transition:background var(--transition); }
        .btn-cancel:hover { background:var(--fondo); }

        .overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.4); z-index:99; }
        @media(max-width:768px) {
            .sidebar { transform:translateX(-100%); }
            .sidebar.open { transform:translateX(0); }
            .overlay.open { display:block; }
            .topbar { left:0; }
            .main { margin-left:0; padding:1.25rem 1rem; }
            .btn-menu { display:flex; }
            .admin-chip span { display:none; }
            .form-grid { grid-template-columns:1fr; }
            .form-card { padding:1.25rem; }
        }
    </style>
</head>
<body>
<div class="layout">

<?php require __DIR__ . '/../includes/sidebar.php'; ?>
<?php require __DIR__ . '/../includes/topbar.php'; ?>

<main class="main">

    <div class="page-header">
        <a href="<?= ADMIN_URL ?>/participantes/index.php" class="btn-back">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            Volver
        </a>
        <h1>Editar participante</h1>
        <span class="page-header-id">#<?= $id ?></span>
    </div>

    <div class="form-card">
        <form method="POST" action="" novalidate data-submit-once="true">
            <?= csrf_field() ?>

            <p class="form-section-title">Datos personales</p>
            <div class="form-grid">

                <div class="field full <?= isset($errors['nombre_completo']) ? 'has-error' : '' ?>">
                    <label for="nombre_completo">Nombre completo <span style="color:#dc2626">*</span></label>
                    <input type="text" id="nombre_completo" name="nombre_completo"
                           value="<?= htmlspecialchars($input['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="200">
                    <?php if (isset($errors['nombre_completo'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['dni']) ? 'has-error' : '' ?>">
                    <label for="dni">DNI <span style="color:#dc2626">*</span></label>
                    <input type="text" id="dni" name="dni"
                           value="<?= htmlspecialchars($input['dni'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="20" style="text-transform:uppercase">
                    <?php if (isset($errors['dni'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['dni'], ENT_QUOTES, 'UTF-8') ?></span>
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

                <div class="field <?= isset($errors['profesion']) ? 'has-error' : '' ?>">
                    <label for="profesion">Profesión / Ocupación <span class="opt">(opcional)</span></label>
                    <input type="text" id="profesion" name="profesion"
                           value="<?= htmlspecialchars($input['profesion'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="150">
                    <?php if (isset($errors['profesion'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['profesion'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['empresa']) ? 'has-error' : '' ?>">
                    <label for="empresa">Empresa / Institución <span class="opt">(opcional)</span></label>
                    <input type="text" id="empresa" name="empresa"
                           value="<?= htmlspecialchars($input['empresa'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="150">
                    <?php if (isset($errors['empresa'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['empresa'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field full">
                    <label for="direccion">Dirección <span class="opt">(opcional)</span></label>
                    <input type="text" id="direccion" name="direccion"
                           value="<?= htmlspecialchars($input['direccion'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="255">
                </div>

            </div>

            <p class="form-section-title">Contacto</p>
            <div class="form-grid">

                <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
                    <label for="email">Correo electrónico <span class="opt">(opcional)</span></label>
                    <input type="email" id="email" name="email"
                           value="<?= htmlspecialchars($input['email'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="100">
                    <?php if (isset($errors['email'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['telefono']) ? 'has-error' : '' ?>">
                    <label for="telefono">Teléfono <span class="opt">(opcional)</span></label>
                    <input type="tel" id="telefono" name="telefono"
                           value="<?= htmlspecialchars($input['telefono'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="20">
                    <?php if (isset($errors['telefono'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['telefono'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Guardar cambios</button>
                <a href="<?= ADMIN_URL ?>/participantes/index.php"><button type="button" class="btn-cancel">Cancelar</button></a>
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
document.getElementById('dni').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});
</script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
