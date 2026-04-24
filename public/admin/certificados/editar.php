<?php
/**
 * admin/certificados/editar.php
 * Editar plantilla de certificado existente.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../../core/auth.php';
require_login();

$id = filter_var(isset($_GET['id']) ? $_GET['id'] : 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    header('Location: ' . ADMIN_URL . '/certificados/index.php');
    exit;
}

$cert = DB::fetchOne(
    "SELECT c.*, cu.nombre AS curso_nombre
       FROM certificados c
       JOIN cursos cu ON cu.id = c.curso_id
      WHERE c.id = :id LIMIT 1",
    [':id' => $id]
);
if (!$cert) {
    $_SESSION['flash'] = ['msg' => 'Plantilla de certificado no encontrada.', 'tipo' => 'error'];
    header('Location: ' . ADMIN_URL . '/certificados/index.php');
    exit;
}

$errors = [];
$input  = [
    'titulo'            => $cert['titulo'],
    'descripcion_logro' => isset($cert['descripcion_logro']) ? $cert['descripcion_logro'] : '',
    'firma_nombre'      => $cert['firma_nombre'],
    'firma_cargo'       => $cert['firma_cargo'],
    'activo'            => $cert['activo'] ? '1' : '0',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    foreach (['titulo','descripcion_logro','firma_nombre','firma_cargo'] as $k) {
        $input[$k] = trim(isset($_POST[$k]) ? $_POST[$k] : '');
    }
    $input['activo'] = isset($_POST['activo']) ? '1' : '0';

    // ── Validación ────────────────────────────────────────────────────────────
    if ($input['titulo'] === '')
        $errors['titulo'] = 'El título es obligatorio.';
    elseif (mb_strlen($input['titulo']) > 255)
        $errors['titulo'] = 'Máximo 255 caracteres.';

    if ($input['firma_nombre'] === '')
        $errors['firma_nombre'] = 'El nombre del firmante es obligatorio.';
    elseif (mb_strlen($input['firma_nombre']) > 150)
        $errors['firma_nombre'] = 'Máximo 150 caracteres.';

    if ($input['firma_cargo'] === '')
        $errors['firma_cargo'] = 'El cargo del firmante es obligatorio.';
    elseif (mb_strlen($input['firma_cargo']) > 150)
        $errors['firma_cargo'] = 'Máximo 150 caracteres.';

    // ── Upload modelo_imagen (opcional: solo si se sube uno nuevo) ─────────────
    $modelo_imagen = $cert['modelo_imagen'];
    $has_modelo = isset($_FILES['modelo_imagen']) && $_FILES['modelo_imagen']['error'] !== UPLOAD_ERR_NO_FILE;
    if ($has_modelo && !empty($_FILES['modelo_imagen']['tmp_name'])) {
        $result = _upload_cert_image_ed('modelo_imagen', 'modelo', ['image/jpeg','image/png']);
        if (is_string($result)) {
            $errors['modelo_imagen'] = $result;
        } else {
            $modelo_imagen = $result['filename'];
        }
    }

    // ── Upload firma_imagen (opcional) ────────────────────────────────────────
    $firma_imagen = isset($cert['firma_imagen_path']) ? $cert['firma_imagen_path'] : null;
    $has_firma = isset($_FILES['firma_imagen']) && $_FILES['firma_imagen']['error'] !== UPLOAD_ERR_NO_FILE;
    if ($has_firma && !empty($_FILES['firma_imagen']['tmp_name'])) {
        $result = _upload_cert_image_ed('firma_imagen', 'firma', ['image/jpeg','image/png']);
        if (is_string($result)) {
            $errors['firma_imagen'] = $result;
        } else {
            $firma_imagen = $result['filename'];
        }
    }

    // ── Actualizar ────────────────────────────────────────────────────────────
    if (empty($errors)) {
        DB::query(
            "UPDATE certificados SET
                titulo            = :titulo,
                descripcion_logro = :desc,
                modelo_imagen     = :modelo,
                firma_nombre      = :fnombre,
                firma_cargo       = :fcargo,
                firma_imagen_path = :fimg,
                activo            = :activo
             WHERE id = :id",
            [
                ':titulo'  => $input['titulo'],
                ':desc'    => $input['descripcion_logro'] ?: null,
                ':modelo'  => $modelo_imagen,
                ':fnombre' => $input['firma_nombre'],
                ':fcargo'  => $input['firma_cargo'],
                ':fimg'    => $firma_imagen,
                ':activo'  => (int)$input['activo'],
                ':id'      => $id,
            ]
        );

        $_SESSION['flash'] = ['msg' => 'Plantilla actualizada exitosamente.', 'tipo' => 'success'];
        header('Location: ' . ADMIN_URL . '/certificados/index.php');
        exit;
    }
}

// ─── Helper de upload ─────────────────────────────────────────────────────────
function _upload_cert_image_ed($field, $prefix, $allowed_mime)
{
    $file     = $_FILES[$field];
    $max_size = 5 * 1024 * 1024; // 5 MB

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'Error al subir el archivo (código ' . $file['error'] . ').';
    }
    if ($file['size'] > $max_size) {
        return 'El archivo no puede superar 5 MB.';
    }

    $mime = false;
    if (function_exists('finfo_open')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
    }
    if ($mime === false) {
        $info = getimagesize($file['tmp_name']);
        if ($info !== false) {
            $mime = $info['mime'];
        }
    }
    if ($mime === false || !in_array($mime, $allowed_mime, true)) {
        return 'Solo se permiten imágenes JPG o PNG (detectado: ' . ($mime ? $mime : 'desconocido') . ').';
    }

    $ext      = $mime === 'image/png' ? 'png' : 'jpg';
    $filename = $prefix . '_' . time() . '_' . bin2hex(openssl_random_pseudo_bytes(4)) . '.' . $ext;
    $dest     = CERT_IMG_PATH . '/' . $filename;

    if (!is_dir(CERT_IMG_PATH)) {
        mkdir(CERT_IMG_PATH, 0755, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return 'No se pudo guardar el archivo. Verifica permisos del directorio.';
    }

    return ['filename' => $filename];
}

$page_title   = 'Editar plantilla';
$active_nav   = 'certificados';
$admin_nombre = htmlspecialchars($_SESSION['admin_user'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar plantilla — Panel Academy</title>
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
        .sidebar-brand img { height:50px; width:auto; object-fit:contain; opacity:.9; }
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
        .curso-badge { font-size:.8rem; color:var(--gris-medio); background:var(--fondo); border:1px solid var(--gris-borde); border-radius:999px; padding:.2rem .75rem; }
        .form-card { background:var(--blanco); border-radius:var(--radio); border:1px solid var(--gris-borde); box-shadow:var(--sombra); padding:2rem; max-width:760px; }
        .form-section-title { font-size:.8rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--verde-medio); margin-bottom:1rem; padding-bottom:.5rem; border-bottom:1px solid var(--gris-borde); }
        .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.1rem 1.5rem; margin-bottom:1.5rem; }
        .form-grid .full { grid-column:1/-1; }
        .field { display:flex; flex-direction:column; gap:.35rem; }
        .field label { font-size:.82rem; font-weight:600; color:var(--gris-texto); }
        .opt { font-weight:400; color:var(--gris-medio); font-size:.75rem; }
        .field input,.field textarea,.field select { padding:.65rem .875rem; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.9rem; font-family:inherit; color:var(--gris-texto); background:var(--blanco); transition:border-color var(--transition),box-shadow var(--transition); outline:none; }
        .field input:focus,.field textarea:focus { border-color:var(--verde-claro); box-shadow:0 0 0 3px rgba(64,145,108,.12); }
        .field textarea { resize:vertical; min-height:80px; }
        .field.has-error input,.field.has-error textarea,.field.has-error .file-zone { border-color:#f87171; }
        .error-msg { font-size:.75rem; color:#dc2626; }
        /* File upload zone */
        .file-zone { border:2px dashed var(--gris-borde); border-radius:var(--radio-sm); padding:1.5rem 1rem; text-align:center; cursor:pointer; transition:border-color var(--transition),background var(--transition); position:relative; }
        .file-zone:hover { border-color:var(--verde-claro); background:rgba(64,145,108,.03); }
        .file-zone input[type="file"] { position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%; }
        .file-zone-icon svg { width:28px; height:28px; color:var(--gris-medio); margin-bottom:.5rem; }
        .file-zone-text { font-size:.82rem; color:var(--gris-medio); line-height:1.5; }
        .file-zone-text strong { color:var(--verde-medio); }
        .file-preview { display:none; margin-top:.75rem; }
        .file-preview img { max-height:80px; border-radius:var(--radio-sm); border:1px solid var(--gris-borde); }
        .current-img { display:flex; align-items:center; gap:.6rem; font-size:.78rem; color:var(--gris-medio); margin-bottom:.5rem; }
        .current-img img { max-height:48px; border-radius:var(--radio-sm); border:1px solid var(--gris-borde); }
        /* Toggle */
        .toggle-wrap { display:flex; align-items:center; gap:.75rem; padding:.5rem 0; }
        .toggle { position:relative; width:44px; height:24px; flex-shrink:0; }
        .toggle input { opacity:0; width:0; height:0; }
        .toggle-slider { position:absolute; cursor:pointer; inset:0; background:var(--gris-borde); border-radius:999px; transition:background .2s; }
        .toggle-slider::before { content:''; position:absolute; width:18px; height:18px; left:3px; bottom:3px; background:#fff; border-radius:50%; transition:transform .2s; }
        .toggle input:checked + .toggle-slider { background:var(--verde-claro); }
        .toggle input:checked + .toggle-slider::before { transform:translateX(20px); }
        .toggle-label { font-size:.85rem; font-weight:500; color:var(--gris-texto); }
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
        <a href="<?= ADMIN_URL ?>/certificados/index.php" class="btn-back">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            Volver
        </a>
        <h1>Editar plantilla</h1>
        <span class="curso-badge"><?= htmlspecialchars($cert['curso_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
    </div>

    <div class="form-card">
        <form method="POST" action="" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <p class="form-section-title">Información del certificado</p>
            <div class="form-grid">

                <div class="field full <?= isset($errors['titulo']) ? 'has-error' : '' ?>">
                    <label for="titulo">Título del certificado <span style="color:#dc2626">*</span></label>
                    <input type="text" id="titulo" name="titulo"
                           value="<?= htmlspecialchars($input['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="255" placeholder="Ej. Certificado de Participación">
                    <?php if (isset($errors['titulo'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['titulo'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field full">
                    <label for="descripcion_logro">Descripción del logro <span class="opt">(opcional)</span></label>
                    <textarea id="descripcion_logro" name="descripcion_logro"
                              placeholder="Ej. Por haber completado satisfactoriamente..."><?= htmlspecialchars($input['descripcion_logro'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

            </div>

            <p class="form-section-title">Firma del certificado</p>
            <div class="form-grid">

                <div class="field <?= isset($errors['firma_nombre']) ? 'has-error' : '' ?>">
                    <label for="firma_nombre">Nombre del firmante <span style="color:#dc2626">*</span></label>
                    <input type="text" id="firma_nombre" name="firma_nombre"
                           value="<?= htmlspecialchars($input['firma_nombre'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="150" placeholder="Ej. Dr. Juan Pérez López">
                    <?php if (isset($errors['firma_nombre'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['firma_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['firma_cargo']) ? 'has-error' : '' ?>">
                    <label for="firma_cargo">Cargo del firmante <span style="color:#dc2626">*</span></label>
                    <input type="text" id="firma_cargo" name="firma_cargo"
                           value="<?= htmlspecialchars($input['firma_cargo'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="150" placeholder="Ej. Director Académico">
                    <?php if (isset($errors['firma_cargo'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['firma_cargo'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['firma_imagen']) ? 'has-error' : '' ?>">
                    <label>Imagen de firma <span class="opt">(opcional — PNG transparente recomendado)</span></label>
                    <?php if (!empty($cert['firma_imagen_path'])): ?>
                    <div class="current-img">
                        <img src="<?= BASE_URL ?>/assets/img/certificados/<?= htmlspecialchars($cert['firma_imagen_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Firma actual">
                        <span>Imagen actual — sube una nueva para reemplazarla</span>
                    </div>
                    <?php endif; ?>
                    <div class="file-zone">
                        <input type="file" name="firma_imagen" accept="image/png,image/jpeg"
                               onchange="previewFile(this,'prev-firma')">
                        <div class="file-zone-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></div>
                        <div class="file-zone-text"><strong>Selecciona</strong> o arrastra la nueva imagen de firma<br>PNG o JPG — máx. 5 MB</div>
                    </div>
                    <div class="file-preview" id="prev-firma"><img src="" alt="Preview firma"></div>
                    <?php if (isset($errors['firma_imagen'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['firma_imagen'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

            </div>

            <p class="form-section-title">Imagen base del certificado</p>
            <div class="form-grid">

                <div class="field full <?= isset($errors['modelo_imagen']) ? 'has-error' : '' ?>">
                    <label>Imagen base <span class="opt">(opcional — sube una nueva para reemplazar la actual)</span></label>
                    <?php if (!empty($cert['modelo_imagen'])): ?>
                    <div class="current-img">
                        <img src="<?= BASE_URL ?>/assets/img/certificados/<?= htmlspecialchars($cert['modelo_imagen'], ENT_QUOTES, 'UTF-8') ?>" alt="Modelo actual">
                        <span>Imagen actual: <code><?= htmlspecialchars($cert['modelo_imagen'], ENT_QUOTES, 'UTF-8') ?></code></span>
                    </div>
                    <?php endif; ?>
                    <div class="file-zone">
                        <input type="file" name="modelo_imagen" accept="image/jpeg,image/png"
                               onchange="previewFile(this,'prev-modelo')">
                        <div class="file-zone-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
                        <div class="file-zone-text"><strong>Selecciona</strong> o arrastra la nueva imagen del certificado<br>JPG o PNG — máx. 5 MB</div>
                    </div>
                    <div class="file-preview" id="prev-modelo"><img src="" alt="Preview modelo"></div>
                    <?php if (isset($errors['modelo_imagen'])): ?>
                        <span class="error-msg"><?= htmlspecialchars($errors['modelo_imagen'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="field full">
                    <label>Estado</label>
                    <div class="toggle-wrap">
                        <label class="toggle">
                            <input type="checkbox" name="activo" value="1" <?= $input['activo'] === '1' ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                        <span class="toggle-label">Plantilla activa (disponible para emitir certificados)</span>
                    </div>
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Guardar cambios</button>
                <a href="<?= ADMIN_URL ?>/certificados/index.php"><button type="button" class="btn-cancel">Cancelar</button></a>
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
function previewFile(input, previewId) {
    var preview = document.getElementById(previewId);
    var img = preview.querySelector('img');
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
