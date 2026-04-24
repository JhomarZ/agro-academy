<?php
/**
 * admin/matriculas/index.php
 * Listado de matrículas de una edición (?edicion_id=X).
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../../core/auth.php';
require_login();

$edicion_id = filter_var(isset($_GET['edicion_id']) ? $_GET['edicion_id'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

// Cargar edición si se filtra
$edicion = null;
if ($edicion_id) {
    $edicion = DB::fetchOne(
        "SELECT e.id, e.nombre_edicion, cu.nombre AS curso_nombre
           FROM ediciones e JOIN cursos cu ON cu.id = e.curso_id
          WHERE e.id = :id LIMIT 1",
        [':id' => $edicion_id]
    );
}

$where  = $edicion_id ? "WHERE m.edicion_id = :eid" : "";
$params = $edicion_id ? [':eid' => $edicion_id] : [];

$matriculas = DB::fetchAll(
    "SELECT m.id, m.estado, m.nota, m.culmino, m.created_at,
            p.nombre_completo, p.dni,
            e.nombre_edicion,
            cu.nombre AS curso_nombre
       FROM matriculas m
       JOIN participantes p  ON p.id  = m.participante_id
       JOIN ediciones     e  ON e.id  = m.edicion_id
       JOIN cursos        cu ON cu.id = e.curso_id
       $where
      ORDER BY m.created_at DESC",
    $params
);

// Ediciones para el filtro rápido
$ediciones = DB::fetchAll(
    "SELECT e.id, e.nombre_edicion, cu.nombre AS curso_nombre
       FROM ediciones e JOIN cursos cu ON cu.id = e.curso_id
      ORDER BY e.fecha_inicio DESC"
);

$flash = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
unset($_SESSION['flash']);

$page_title   = 'Matrículas';
$active_nav   = 'matriculas';
$admin_nombre = htmlspecialchars($_SESSION['admin_user'], ENT_QUOTES, 'UTF-8');

$estado_labels = [
    'en_curso'    => ['label' => 'En curso',    'cls' => 'badge-curso'],
    'aprobado'    => ['label' => 'Aprobado',    'cls' => 'badge-aprobado'],
    'desaprobado' => ['label' => 'Desaprobado', 'cls' => 'badge-desaprobado'],
    'abandono'    => ['label' => 'Abandono',    'cls' => 'badge-abandono'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matrículas — Panel Academy</title>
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
        .btn-primary { display:inline-flex; align-items:center; gap:.45rem; padding:.6rem 1.1rem; background:linear-gradient(135deg,var(--verde-medio),var(--verde-claro)); color:#fff; border:none; border-radius:var(--radio-sm); font-size:.85rem; font-weight:600; font-family:inherit; cursor:pointer; transition:opacity var(--transition),transform var(--transition); box-shadow:0 2px 8px rgba(45,106,79,.3); white-space:nowrap; }
        .btn-primary:hover { opacity:.9; transform:translateY(-1px); }
        .btn-primary svg { width:16px; height:16px; }
        .alert { padding:.8rem 1rem; border-radius:var(--radio-sm); font-size:.85rem; margin-bottom:1.5rem; display:flex; align-items:center; gap:.6rem; }
        .alert-success { background:var(--verde-suave); border:1px solid #b7e4c7; color:var(--verde-oscuro); }
        .alert-error   { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; }
        .alert svg { width:16px; height:16px; flex-shrink:0; }
        .edicion-info { display:flex; align-items:center; gap:.65rem; margin-bottom:1.25rem; padding:.7rem 1rem; background:var(--verde-suave); border-radius:var(--radio-sm); font-size:.85rem; color:var(--verde-oscuro); }
        .edicion-info svg { width:16px; height:16px; flex-shrink:0; }
        .filter-bar { display:flex; align-items:center; gap:.75rem; margin-bottom:1.25rem; flex-wrap:wrap; }
        .filter-bar select { padding:.5rem .875rem; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.85rem; font-family:inherit; color:var(--gris-texto); background:var(--blanco); outline:none; cursor:pointer; }
        .filter-bar select:focus { border-color:var(--verde-claro); }
        .btn-filter-clear { display:inline-flex; align-items:center; gap:.35rem; padding:.45rem .75rem; background:none; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.8rem; font-family:inherit; color:var(--gris-medio); cursor:pointer; }
        .btn-filter-clear:hover { background:var(--fondo); }
        .section { background:var(--blanco); border-radius:var(--radio); border:1px solid var(--gris-borde); box-shadow:var(--sombra); overflow:hidden; }
        .table-wrap { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; font-size:.825rem; }
        thead th { padding:.7rem 1rem; text-align:left; font-size:.72rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:var(--gris-medio); background:var(--fondo); border-bottom:1px solid var(--gris-borde); white-space:nowrap; }
        tbody tr { border-bottom:1px solid var(--gris-borde); transition:background var(--transition); }
        tbody tr:last-child { border-bottom:none; }
        tbody tr:hover { background:#fafafa; }
        tbody td { padding:.8rem 1rem; vertical-align:middle; }
        .td-nombre { font-weight:600; color:var(--verde-oscuro); }
        .td-edicion { font-size:.78rem; color:var(--gris-medio); margin-top:.15rem; }
        .badge { display:inline-flex; align-items:center; padding:.2rem .65rem; border-radius:999px; font-size:.7rem; font-weight:600; }
        .badge-curso       { background:#eff6ff; color:#1d4ed8; }
        .badge-aprobado    { background:var(--verde-suave); color:var(--verde-medio); }
        .badge-desaprobado { background:#fff7ed; color:#c2410c; }
        .badge-abandono    { background:#f3f4f6; color:var(--gris-medio); }
        .culmino-si { color:var(--verde-medio); font-weight:600; font-size:.78rem; }
        .culmino-no { color:var(--gris-medio); font-size:.78rem; }
        .actions { display:flex; align-items:center; gap:.4rem; }
        .btn-action { display:inline-flex; align-items:center; gap:.3rem; padding:.28rem .7rem; border-radius:var(--radio-sm); font-size:.72rem; font-weight:600; font-family:inherit; border:1.5px solid; cursor:pointer; transition:background var(--transition); white-space:nowrap; }
        .btn-edit { background:var(--fondo); border-color:var(--gris-borde); color:var(--gris-texto); }
        .btn-edit:hover { background:#e9eaec; }
        .btn-action svg { width:12px; height:12px; }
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
            <h1>Matrículas</h1>
            <p>Participantes inscritos en ediciones de cursos</p>
        </div>
        <?php
        $crear_url = ADMIN_URL . '/matriculas/crear.php' . ($edicion_id ? '?edicion_id=' . $edicion_id : '');
        ?>
        <a href="<?= $crear_url ?>" class="btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nueva matrícula
        </a>
    </div>

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['tipo'] === 'success' ? 'success' : 'error' ?>">
        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        <?= htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <?php if ($edicion): ?>
    <div class="edicion-info">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        <span>
            Filtrando por: <strong><?= htmlspecialchars($edicion['nombre_edicion'], ENT_QUOTES, 'UTF-8') ?></strong>
            — <?= htmlspecialchars($edicion['curso_nombre'], ENT_QUOTES, 'UTF-8') ?>
        </span>
    </div>
    <?php endif; ?>

    <form method="GET" class="filter-bar">
        <select name="edicion_id" onchange="this.form.submit()">
            <option value="">— Todas las ediciones —</option>
            <?php foreach ($ediciones as $e): ?>
            <option value="<?= (int)$e['id'] ?>" <?= (int)$edicion_id === (int)$e['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($e['nombre_edicion'] . ' — ' . $e['curso_nombre'], ENT_QUOTES, 'UTF-8') ?>
            </option>
            <?php endforeach; ?>
        </select>
        <?php if ($edicion_id): ?>
        <a href="<?= ADMIN_URL ?>/matriculas/index.php" class="btn-filter-clear">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            Limpiar
        </a>
        <?php endif; ?>
    </form>

    <div class="section">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Participante</th>
                        <?php if (!$edicion_id): ?><th>Edición / Curso</th><?php endif; ?>
                        <th>Estado</th>
                        <th>Nota</th>
                        <th>Culminó</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($matriculas)): ?>
                    <tr class="empty-row">
                        <td colspan="<?= $edicion_id ? 6 : 7 ?>">No hay matrículas registradas<?= $edicion_id ? ' para esta edición' : '' ?>.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($matriculas as $m): ?>
                    <tr>
                        <td style="color:var(--gris-medio)"><?= (int)$m['id'] ?></td>
                        <td>
                            <div class="td-nombre"><?= htmlspecialchars($m['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div style="font-family:monospace;font-size:.75rem;color:var(--gris-medio)"><?= htmlspecialchars($m['dni'], ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <?php if (!$edicion_id): ?>
                        <td>
                            <div class="td-nombre" style="font-size:.82rem"><?= htmlspecialchars($m['nombre_edicion'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="td-edicion"><?= htmlspecialchars($m['curso_nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <?php endif; ?>
                        <td>
                            <?php $el = isset($estado_labels[$m['estado']]) ? $estado_labels[$m['estado']] : ['label'=>$m['estado'],'cls'=>'']; ?>
                            <span class="badge <?= $el['cls'] ?>"><?= $el['label'] ?></span>
                        </td>
                        <td><?= $m['nota'] !== null ? htmlspecialchars($m['nota'], ENT_QUOTES, 'UTF-8') : '<span style="color:var(--gris-medio)">—</span>' ?></td>
                        <td>
                            <?php if ($m['culmino']): ?>
                                <span class="culmino-si">Sí</span>
                            <?php else: ?>
                                <span class="culmino-no">No</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="<?= ADMIN_URL ?>/matriculas/editar.php?id=<?= (int)$m['id'] ?>" class="btn-action btn-edit">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    Editar
                                </a>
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
</script>
</body>
</html>
