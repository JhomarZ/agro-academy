<?php
/**
 * admin/includes/topbar.php
 * Topbar reutilizable. Requiere $page_title y $admin_nombre definidas.
 */
$page_title   = isset($page_title)   ? $page_title   : 'Panel';
$admin_nombre = isset($admin_nombre) ? $admin_nombre : '';
$inicial      = mb_strtoupper(mb_substr(strip_tags($admin_nombre), 0, 1));
?>
<header class="topbar">
    <div class="topbar-left">
        <button class="btn-menu" onclick="toggleSidebar()" aria-label="Menú">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <span class="topbar-title"><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <div class="topbar-right">
        <div class="admin-chip">
            <div class="admin-avatar"><?= $inicial ?></div>
            <span><?= $admin_nombre ?></span>
        </div>
        <a href="<?= ADMIN_URL ?>/logout.php">
            <button class="btn-logout">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Salir
            </button>
        </a>
    </div>
</header>
