<?php
/**
 * admin/participantes/index.php
 * Listado de participantes con búsqueda por nombre o DNI.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../../core/auth.php';
require_login();

// ─── Búsqueda ─────────────────────────────────────────────────────────────────
$q = trim(isset($_GET['q']) ? $_GET['q'] : '');

if ($q !== '') {
    $like = '%' . $q . '%';
    $participantes = DB::fetchAll(
        "SELECT id, nombre_completo, dni, email, telefono, empresa
           FROM participantes
          WHERE nombre_completo LIKE :q OR dni LIKE :q2
          ORDER BY nombre_completo ASC",
        [':q' => $like, ':q2' => $like]
    );
} else {
    $participantes = DB::fetchAll(
        "SELECT id, nombre_completo, dni, email, telefono, empresa
           FROM participantes
          ORDER BY created_at DESC"
    );
}

// Flash
$flash = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
unset($_SESSION['flash']);

$page_title   = 'Participantes';
$active_nav   = 'participantes';
$admin_nombre = htmlspecialchars($_SESSION['admin_user'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Participantes — Panel Academy</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --verde-oscuro:#1a3d2b; --verde-medio:#2d6a4f; --verde-claro:#40916c;
            --verde-suave:#d8f3dc; --fondo:#f3f4f6; --blanco:#ffffff;
            --gris-texto:#374151; --gris-medio:#6b7280; --gris-borde:#e5e7eb;
            --sidebar-w:240px; --topbar-h:64px;
            --radio:12px; --radio-sm:8px;
            --sombra:0 1px 4px rgba(0,0,0,.08);
            --transition:.18s ease;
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

        .page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:1.75rem; flex-wrap:wrap; gap:1rem; }
        .page-header h1 { font-size:1.35rem; font-weight:700; color:var(--verde-oscuro); }
        .page-header p { font-size:.85rem; color:var(--gris-medio); margin-top:.2rem; }
        .btn-primary { display:inline-flex; align-items:center; gap:.45rem; padding:.6rem 1.1rem; background:linear-gradient(135deg,var(--verde-medio),var(--verde-claro)); color:#fff; border:none; border-radius:var(--radio-sm); font-size:.85rem; font-weight:600; font-family:inherit; cursor:pointer; transition:opacity var(--transition),transform var(--transition); box-shadow:0 2px 8px rgba(45,106,79,.3); }
        .btn-primary:hover { opacity:.9; transform:translateY(-1px); }
        .btn-primary svg { width:16px; height:16px; }

        .alert { padding:.8rem 1rem; border-radius:var(--radio-sm); font-size:.85rem; margin-bottom:1.5rem; display:flex; align-items:center; gap:.6rem; }
        .alert-success { background:var(--verde-suave); border:1px solid #b7e4c7; color:var(--verde-oscuro); }
        .alert-error   { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; }
        .alert svg { width:16px; height:16px; flex-shrink:0; }

        /* Toolbar: buscador + botón */
        .toolbar { display:flex; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.25rem; flex-wrap:wrap; }
        .search-form { display:flex; align-items:center; gap:.5rem; flex:1; max-width:380px; }
        .search-wrap { position:relative; flex:1; }
        .search-wrap svg { position:absolute; left:.75rem; top:50%; transform:translateY(-50%); width:15px; height:15px; color:var(--gris-medio); pointer-events:none; }
        .search-wrap input { width:100%; padding:.55rem .875rem .55rem 2.25rem; border:1.5px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:.875rem; font-family:inherit; outline:none; transition:border-color var(--transition),box-shadow var(--transition); background:var(--blanco); color:var(--gris-texto); }
        .search-wrap input:focus { border-color:var(--verde-claro); box-shadow:0 0 0 3px rgba(64,145,108,.12); }
        .btn-search { padding:.55rem .875rem; background:var(--verde-oscuro); color:#fff; border:none; border-radius:var(--radio-sm); font-size:.82rem; font-weight:600; font-family:inherit; cursor:pointer; transition:opacity var(--transition); }
        .btn-search:hover { opacity:.85; }
        .btn-clear { font-size:.78rem; color:var(--gris-medio); text-decoration:underline; white-space:nowrap; }
        .btn-clear:hover { color:var(--gris-texto); }
        .result-count { font-size:.8rem; color:var(--gris-medio); }

        .section { background:var(--blanco); border-radius:var(--radio); border:1px solid var(--gris-borde); box-shadow:var(--sombra); overflow:hidden; }
        .table-wrap { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; font-size:.825rem; }
        thead th { padding:.7rem 1.1rem; text-align:left; font-size:.72rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:var(--gris-medio); background:var(--fondo); border-bottom:1px solid var(--gris-borde); white-space:nowrap; }
        tbody tr { border-bottom:1px solid var(--gris-borde); transition:background var(--transition); }
        tbody tr:last-child { border-bottom:none; }
        tbody tr:hover { background:#fafafa; }
        tbody td { padding:.8rem 1.1rem; vertical-align:middle; }
        .td-nombre { font-weight:600; color:var(--verde-oscuro); white-space:nowrap; }
        .td-dni { font-family:monospace; font-size:.8rem; color:var(--gris-texto); }
        .td-muted { color:var(--gris-medio); }
        .td-empresa { max-width:160px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; color:var(--gris-texto); }

        .btn-icon { display:inline-flex; align-items:center; justify-content:center; width:30px; height:30px; border-radius:var(--radio-sm); border:1.5px solid var(--gris-borde); background:var(--blanco); cursor:pointer; color:var(--gris-medio); transition:background var(--transition),color var(--transition),border-color var(--transition); }
        .btn-icon:hover { background:var(--fondo); color:var(--verde-medio); border-color:var(--verde-suave); }
        .btn-icon svg { width:14px; height:14px; }

        .empty-row td { text-align:center; padding:3rem; color:var(--gris-medio); }

        .overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.4); z-index:99; }
        @media(max-width:768px) {
            .sidebar { transform:translateX(-100%); }
            .sidebar.open { transform:translateX(0); }
            .overlay.open { display:block; }
            .topbar { left:0; }
            .main { margin-left:0; padding:1.25rem 1rem; }
            .btn-menu { display:flex; }
            .admin-chip span { display:none; }
            .toolbar { flex-direction:column; align-items:stretch; }
            .search-form { max-width:100%; }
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
            <h1>Participantes</h1>
            <p>Gestión de personas registradas en los cursos</p>
        </div>
        <a href="<?= ADMIN_URL ?>/participantes/crear.php" class="btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nuevo participante
        </a>
    </div>

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['tipo'] === 'success' ? 'success' : 'error' ?>">
        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        <?= htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <div class="toolbar">
        <form method="GET" action="" class="search-form">
            <div class="search-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="Buscar por nombre o DNI…" autofocus>
            </div>
            <button type="submit" class="btn-search">Buscar</button>
            <?php if ($q !== ''): ?>
                <a href="<?= ADMIN_URL ?>/participantes/index.php" class="btn-clear">Limpiar</a>
            <?php endif; ?>
        </form>
        <?php if ($q !== ''): ?>
            <span class="result-count"><?= count($participantes) ?> resultado<?= count($participantes) !== 1 ? 's' : '' ?> para «<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>»</span>
        <?php endif; ?>
    </div>

    <div class="section">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nombre completo</th>
                        <th>DNI</th>
                        <th>Email</th>
                        <th>Teléfono</th>
                        <th>Empresa / Inst.</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($participantes)): ?>
                    <tr class="empty-row">
                        <td colspan="7">
                            <?= $q !== '' ? 'No se encontraron participantes para «' . htmlspecialchars($q, ENT_QUOTES, 'UTF-8') . '».' : 'No hay participantes registrados aún.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($participantes as $p): ?>
                    <tr>
                        <td style="color:var(--gris-medio)"><?= (int)$p['id'] ?></td>
                        <td class="td-nombre"><?= htmlspecialchars($p['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="td-dni"><?= htmlspecialchars($p['dni'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="td-muted"><?= $p['email'] ? htmlspecialchars($p['email'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        <td class="td-muted"><?= $p['telefono'] ? htmlspecialchars($p['telefono'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        <td class="td-empresa"><?= $p['empresa'] ? htmlspecialchars($p['empresa'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        <td>
                            <a href="<?= ADMIN_URL ?>/participantes/editar.php?id=<?= (int)$p['id'] ?>" class="btn-icon" title="Editar participante">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </a>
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
