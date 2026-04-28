<?php
/**
 * admin/ediciones/index.php
 * Listado de ediciones, filtrable por curso.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../../core/auth.php';
require_login();

// Filtro por curso
$filtro_curso = filter_var(isset($_GET['curso_id']) ? $_GET['curso_id'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

$cursos = DB::fetchAll("SELECT id, nombre FROM cursos ORDER BY nombre ASC");

$where  = $filtro_curso ? "WHERE e.curso_id = :cid" : "";
$params = $filtro_curso ? [':cid' => $filtro_curso] : [];

$ediciones = DB::fetchAll(
    "SELECT e.id, e.nombre_edicion, e.fecha_inicio, e.fecha_fin, e.total_horas,
            e.instructor, e.activo, e.created_at,
            cu.nombre AS curso_nombre,
            (SELECT COUNT(*) FROM matriculas m WHERE m.edicion_id = e.id) AS total_matriculados
       FROM ediciones e
       JOIN cursos cu ON cu.id = e.curso_id
       $where
      ORDER BY e.fecha_inicio DESC",
    $params
);

$flash = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
unset($_SESSION['flash']);

$page_title   = 'Ediciones';
$active_nav   = 'ediciones';
$admin_nombre = htmlspecialchars($_SESSION['admin_user'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ediciones — Panel Academy</title>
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
        .page-header { display:flex; align-items:flex-start; justify-content:space-between; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem; }
        .page-header h1 { font-size:1.35rem; font-weight:700; color:var(--verde-oscuro); }
        .page-header p { font-size:.85rem; color:var(--gris-medio); margin-top:.2rem; }
        .btn-primary { display:inline-flex; align-items:center; gap:.45rem; padding:.6rem 1.1rem; background:linear-gradient(135deg,var(--verde-medio),var(--verde-claro)); color:#fff; border:none; border-radius:var(--radio-sm); font-size:.85rem; font-weight:600; font-family:inherit; cursor:pointer; transition:opacity var(--transition),transform var(--transition); box-shadow:0 2px 8px rgba(45,106,79,.3); }
        .btn-primary:hover { opacity:.9; transform:translateY(-1px); }
        .btn-primary svg { width:16px; height:16px; }
        .alert { padding:.8rem 1rem; border-radius:var(--radio-sm); font-size:.85rem; margin-bottom:1.5rem; display:flex; align-items:center; gap:.6rem; }
        .alert-success { background:var(--verde-suave); border:1px solid #b7e4c7; color:var(--verde-oscuro); }
        .alert-error   { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; }
        .alert svg { width:16px; height:16px; flex-shrink:0; }
        /* Filtro */
        .filter-bar { display:flex; align-items:center; gap:.75rem; margin-bottom:1.25rem; flex-wrap:wrap; }
        .filter-bar select { padding:.5rem .875rem; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.85rem; font-family:inherit; color:var(--gris-texto); background:var(--blanco); outline:none; cursor:pointer; }
        .filter-bar select:focus { border-color:var(--verde-claro); }
        .btn-filter-clear { display:inline-flex; align-items:center; gap:.35rem; padding:.45rem .75rem; background:none; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.8rem; font-family:inherit; color:var(--gris-medio); cursor:pointer; }
        .btn-filter-clear:hover { background:var(--fondo); }
        /* Tabla */
        .section { background:var(--blanco); border-radius:var(--radio); border:1px solid var(--gris-borde); box-shadow:var(--sombra); overflow:hidden; }
        .table-wrap { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; font-size:.825rem; }
        thead th { padding:.7rem 1rem; text-align:left; font-size:.72rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:var(--gris-medio); background:var(--fondo); border-bottom:1px solid var(--gris-borde); white-space:nowrap; }
        tbody tr { border-bottom:1px solid var(--gris-borde); transition:background var(--transition); }
        tbody tr:last-child { border-bottom:none; }
        tbody tr:hover { background:#fafafa; }
        tbody td { padding:.8rem 1rem; vertical-align:middle; }
        .td-nombre { font-weight:600; color:var(--verde-oscuro); }
        .td-curso { font-size:.78rem; color:var(--gris-medio); margin-top:.15rem; }
        .badge { display:inline-flex; align-items:center; padding:.2rem .65rem; border-radius:999px; font-size:.7rem; font-weight:600; }
        .badge-activo   { background:var(--verde-suave); color:var(--verde-medio); }
        .badge-inactivo { background:#f3f4f6; color:var(--gris-medio); }
        .counter { font-size:.75rem; font-weight:600; color:var(--gris-medio); background:var(--fondo); padding:.15rem .55rem; border-radius:999px; border:1px solid var(--gris-borde); }
        .actions { display:flex; align-items:center; gap:.4rem; flex-wrap:wrap; }
        .btn-action { display:inline-flex; align-items:center; gap:.3rem; padding:.28rem .7rem; border-radius:var(--radio-sm); font-size:.72rem; font-weight:600; font-family:inherit; border:1.5px solid; cursor:pointer; transition:background var(--transition); white-space:nowrap; }
        .btn-edit  { background:var(--fondo); border-color:var(--gris-borde); color:var(--gris-texto); }
        .btn-edit:hover  { background:#e9eaec; }
        .btn-mat   { background:#eff6ff; border-color:#bfdbfe; color:#1d4ed8; }
        .btn-mat:hover   { background:#dbeafe; }
        .btn-emit  { background:var(--verde-suave); border-color:#b7e4c7; color:var(--verde-medio); }
        .btn-emit:hover  { background:#b7e4c7; }
        .btn-action svg { width:12px; height:12px; }
        .btn-link  { background:#f5f3ff; border-color:#ddd6fe; color:#6d28d9; }
        .btn-link:hover  { background:#ede9fe; }
        .empty-row td { text-align:center; padding:3rem; color:var(--gris-medio); }
        .overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.4); z-index:99; }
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
        <div>
            <h1>Ediciones</h1>
            <p>Dictados de cursos con fechas, horas e instructor</p>
        </div>
        <a href="<?= ADMIN_URL ?>/ediciones/crear.php" class="btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nueva edición
        </a>
    </div>

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['tipo'] === 'success' ? 'success' : 'error' ?>">
        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        <?= htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <form method="GET" class="filter-bar">
        <select name="curso_id" onchange="this.form.submit()">
            <option value="">— Todos los cursos —</option>
            <?php foreach ($cursos as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (int)$filtro_curso === (int)$c['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8') ?>
            </option>
            <?php endforeach; ?>
        </select>
        <?php if ($filtro_curso): ?>
        <a href="<?= ADMIN_URL ?>/ediciones/index.php" class="btn-filter-clear">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            Limpiar filtro
        </a>
        <?php endif; ?>
    </form>

    <div class="section">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Edición / Curso</th>
                        <th>Fechas</th>
                        <th>Horas</th>
                        <th>Instructor</th>
                        <th>Matriculados</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($ediciones)): ?>
                    <tr class="empty-row"><td colspan="8">No hay ediciones registradas<?= $filtro_curso ? ' para este curso' : '' ?>.</td></tr>
                <?php else: ?>
                    <?php foreach ($ediciones as $e): ?>
                    <tr>
                        <td style="color:var(--gris-medio)"><?= (int)$e['id'] ?></td>
                        <td>
                            <div class="td-nombre"><?= htmlspecialchars($e['nombre_edicion'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="td-curso"><?= htmlspecialchars($e['curso_nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <td style="white-space:nowrap; font-size:.8rem;">
                            <?= htmlspecialchars(date('d/m/Y', strtotime($e['fecha_inicio'])), ENT_QUOTES, 'UTF-8') ?>
                            <span style="color:var(--gris-medio)">→</span>
                            <?= htmlspecialchars(date('d/m/Y', strtotime($e['fecha_fin'])), ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td style="text-align:center"><?= (int)$e['total_horas'] ?>h</td>
                        <td style="max-width:140px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                            <?= htmlspecialchars($e['instructor'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td style="text-align:center"><span class="counter"><?= (int)$e['total_matriculados'] ?></span></td>
                        <td>
                            <?php if ($e['activo']): ?>
                                <span class="badge badge-activo">Activa</span>
                            <?php else: ?>
                                <span class="badge badge-inactivo">Inactiva</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="<?= ADMIN_URL ?>/ediciones/editar.php?id=<?= (int)$e['id'] ?>" class="btn-action btn-edit">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    Editar
                                </a>
                                <a href="<?= ADMIN_URL ?>/matriculas/index.php?edicion_id=<?= (int)$e['id'] ?>" class="btn-action btn-mat">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                                    Matrículas
                                </a>
                                <a href="<?= ADMIN_URL ?>/certificados/emitir.php?edicion_id=<?= (int)$e['id'] ?>" class="btn-action btn-emit">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
                                    Emitir cert.
                                </a>
                                <button type="button" class="btn-action btn-link"
                                        onclick="copiarLink(this, '<?= BASE_URL ?>/registro/?edicion_id=<?= (int)$e['id'] ?>')">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>
                                    Copiar link
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>
</div>
<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('open');
}

function copiarLink(btn, url) {
    var original = btn.innerHTML;
    function mostrarOk() {
        btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:12px;height:12px"><polyline points="20 6 9 17 4 12"/></svg> ¡Copiado!';
        btn.style.background = '#d8f3dc';
        btn.style.borderColor = '#b7e4c7';
        btn.style.color = '#2d6a4f';
        setTimeout(function () {
            btn.innerHTML = original;
            btn.style.background = '';
            btn.style.borderColor = '';
            btn.style.color = '';
        }, 2000);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(mostrarOk).catch(function () { fallbackCopy(url, mostrarOk); });
    } else {
        fallbackCopy(url, mostrarOk);
    }
}

function fallbackCopy(url, callback) {
    var ta = document.createElement('textarea');
    ta.value = url;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.focus();
    ta.select();
    try { document.execCommand('copy'); callback(); } catch (e) { window.prompt('Copia este enlace:', url); }
    document.body.removeChild(ta);
}
</script>
</body>
</html>
