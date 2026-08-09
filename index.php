<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = currentUser();
$db = getDB();

$folders = $db->prepare("SELECT f.*, (SELECT COUNT(*) FROM notes n WHERE n.folder_id=f.id AND n.is_trashed=0) as note_count FROM folders f WHERE user_id = ? ORDER BY position, name");
$folders->execute([$user['id']]);
$folders = $folders->fetchAll();

$stats = $db->prepare("SELECT
    SUM(CASE WHEN is_trashed=0 AND is_archived=0 THEN 1 ELSE 0 END) as total,
    SUM(CASE WHEN is_favorite=1 AND is_trashed=0 THEN 1 ELSE 0 END) as favorites,
    SUM(CASE WHEN is_archived=1 AND is_trashed=0 THEN 1 ELSE 0 END) as archived,
    SUM(CASE WHEN is_trashed=1 THEN 1 ELSE 0 END) as trashed,
    SUM(CASE WHEN is_trashed=0 THEN word_count ELSE 0 END) as total_words
    FROM notes WHERE user_id = ?");
$stats->execute([$user['id']]);
$stats = $stats->fetch();

$hour = (int)date('H');
$greeting = $hour < 6 ? 'Nottataccia' : ($hour < 12 ? 'Buongiorno' : ($hour < 18 ? 'Buon pomeriggio' : 'Buonasera'));
?>
<!DOCTYPE html>
<html lang="it" data-theme="<?= sanitize($user['theme']) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NoteFlow · Dashboard</title>
<link rel="stylesheet" href="assets/css/themes.css?v=2">
<link rel="stylesheet" href="assets/css/app.css?v=2">
</head>
<body>
<div class="blob-field">
    <div class="blob blob1"></div>
    <div class="blob blob2"></div>
</div>

<div class="app-shell">
    <div class="sidebar-reopen-btn" id="sidebarReopenBtn" onclick="toggleSidebar()" title="Apri menu">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
    </div>

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="brand">
                <div class="brand-icon">📝</div>
                <div class="brand-name">NoteFlow</div>
            </div>
            <button class="icon-btn" onclick="toggleSidebar()" title="Chiudi menu">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="user-chip" onclick="openProfileModal()">
            <div class="user-avatar" style="background:<?= sanitize($user['avatar_color']) ?>22; color:<?= sanitize($user['avatar_color']) ?>"><?= $user['avatar_emoji'] ?></div>
            <div class="user-info">
                <div class="user-name"><?= sanitize($user['name']) ?></div>
                <div class="user-email"><?= sanitize($user['email']) ?></div>
            </div>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
        </div>

        <div class="sidebar-search">
            <div class="search-box">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.3-4.3"/></svg>
                <input type="text" id="searchInput" placeholder="Cerca note..." oninput="handleSearch(this.value)">
                <span class="kbd-hint">/</span>
            </div>
        </div>

        <button class="btn-new-note" onclick="createNewNote()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
            Nuova nota
        </button>

        <nav class="sidebar-nav">
            <div class="nav-section">
                <div class="nav-item active" data-filter="all" onclick="setFilter('all', this)">
                    <span class="nav-icon">🏠</span> Tutte le note <span class="nav-count" id="countAll"><?= (int)$stats['total'] ?></span>
                </div>
                <div class="nav-item" data-filter="favorites" onclick="setFilter('favorites', this)">
                    <span class="nav-icon">⭐</span> Preferiti <span class="nav-count" id="countFav"><?= (int)$stats['favorites'] ?></span>
                </div>
                <div class="nav-item" data-filter="archived" onclick="setFilter('archived', this)">
                    <span class="nav-icon">🗄️</span> Archiviate <span class="nav-count" id="countArc"><?= (int)$stats['archived'] ?></span>
                </div>
                <div class="nav-item" data-filter="trashed" onclick="setFilter('trashed', this)">
                    <span class="nav-icon">🗑️</span> Cestino <span class="nav-count" id="countTrash"><?= (int)$stats['trashed'] ?></span>
                </div>
            </div>

            <div class="nav-section">
                <div class="nav-section-title">
                    Cartelle
                    <div class="folder-add-btn" onclick="openFolderModal()" title="Nuova cartella">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                    </div>
                </div>
                <div id="foldersList">
                    <?php foreach ($folders as $f): ?>
                    <div class="folder-item" data-folder-id="<?= $f['id'] ?>" onclick="setFolder(<?= $f['id'] ?>, this)" oncontextmenu="showFolderCtx(event, <?= $f['id'] ?>, '<?= htmlspecialchars(addslashes($f['name'])) ?>', '<?= $f['emoji'] ?>', '<?= $f['color'] ?>')">
                        <span><?= $f['emoji'] ?></span>
                        <span style="flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= sanitize($f['name']) ?></span>
                        <span class="nav-count"><?= $f['note_count'] ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($folders)): ?>
                    <div style="padding:10px; font-size:12px; color:var(--text-tertiary);">Nessuna cartella ancora</div>
                    <?php endif; ?>
                </div>
            </div>
        </nav>

        <div class="sidebar-footer">
            <button class="icon-btn" onclick="openThemeModal()" title="Temi e colori" style="flex:1;">🎨 Temi</button>
            <button class="icon-btn" onclick="downloadBackup()" title="Scarica backup (.zip)">💾</button>
            <button class="icon-btn" onclick="document.getElementById('importFileInput').click()" title="Importa backup (.zip)">📥</button>
            <button class="icon-btn" onclick="window.location.href='logout.php'" title="Esci">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg>
            </button>
        </div>
        <input type="file" id="importFileInput" accept=".zip" style="display:none;" onchange="uploadBackupFile(this.files[0])">
    </aside>

    <!-- MAIN -->
    <main class="main-area">
        <div class="topbar">
            <button class="icon-btn mobile-toggle" onclick="toggleSidebarMobile()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
            </button>
            <h2 id="viewTitle">Tutte le note</h2>
            <div class="topbar-actions">
                <button id="btnEmptyTrash" class="ctx-item danger" style="display:none;" onclick="confirmEmptyTrash()">🗑️ Svuota cestino</button>
                <div class="view-toggle">
                    <button class="active" id="btnGrid" onclick="setView('grid')">▦ Griglia</button>
                    <button id="btnList" onclick="setView('list')">☰ Lista</button>
                </div>
            </div>
        </div>

        <div class="content-scroll" id="contentScroll">
            <div class="hero-welcome" id="heroWelcome">
                <h1><?= $greeting ?>, <?= explode(' ', sanitize($user['name']))[0] ?> <?= $user['avatar_emoji'] ?></h1>
                <p>Pronto a mettere per iscritto qualche bella idea oggi?</p>
                <div class="hero-stats">
                    <div><div class="hero-stat-num"><?= (int)$stats['total'] ?></div><div class="hero-stat-label">Note attive</div></div>
                    <div><div class="hero-stat-num"><?= (int)$stats['favorites'] ?></div><div class="hero-stat-label">Preferiti</div></div>
                    <div><div class="hero-stat-num"><?= number_format((int)$stats['total_words'], 0, ',', '.') ?></div><div class="hero-stat-label">Parole scritte</div></div>
                </div>
                <div class="quick-write" onclick="document.getElementById('quickInput').focus()">
                    <span style="font-size:18px;">✍️</span>
                    <input type="text" id="quickInput" placeholder="Scrivi il titolo di una nuova nota e premi Invio..." onkeydown="if(event.key==='Enter') quickCreateNote(this.value)">
                </div>
            </div>

            <div id="notesContainer" class="notes-grid"></div>
        </div>
    </main>
</div>

<!-- TOAST -->
<div class="toast" id="toast"></div>

<!-- THEME MODAL -->
<div class="modal-overlay" id="themeModal" style="display:none;" onclick="if(event.target===this) closeModal('themeModal')">
    <div class="modal-box wide">
        <div class="modal-header">
            <h3>🎨 Personalizza l'aspetto</h3>
            <div class="modal-close" onclick="closeModal('themeModal')">✕</div>
        </div>
        <p style="color:var(--text-secondary); font-size:13px; margin-bottom:4px;">Scegli tra tante palette, chiare e scure, con la tonalità che preferisci.</p>
        <div class="theme-grid" id="themeGrid"></div>
    </div>
</div>

<!-- PROFILE MODAL -->
<div class="modal-overlay" id="profileModal" style="display:none;" onclick="if(event.target===this) closeModal('profileModal')">
    <div class="modal-box">
        <div class="modal-header">
            <h3>👤 Il tuo profilo</h3>
            <div class="modal-close" onclick="closeModal('profileModal')">✕</div>
        </div>
        <div style="text-align:center; margin-bottom:18px;">
            <div class="editor-emoji-pick" onclick="toggleProfileEmojiPicker()" id="profileEmojiDisplay" style="font-size:44px;"><?= $user['avatar_emoji'] ?></div>
            <div class="emoji-grid" id="profileEmojiGrid" style="display:none;"></div>
        </div>
        <div class="form-group">
            <label>Nome</label>
            <input type="text" id="profileName" class="form-input" value="<?= sanitize($user['name']) ?>">
        </div>
        <div class="form-group">
            <label>Colore avatar</label>
            <div class="color-grid" id="profileColorGrid"></div>
        </div>
        <button class="btn-primary" onclick="saveProfile()">Salva modifiche</button>

        <div style="margin-top:24px; padding-top:20px; border-top:1px solid var(--border);">
            <h3 style="font-size:14px; margin-bottom:12px;">🔒 Cambia password</h3>
            <div class="form-group">
                <label>Password attuale</label>
                <input type="password" id="curPass" class="form-input">
            </div>
            <div class="form-group">
                <label>Nuova password</label>
                <input type="password" id="newPass" class="form-input">
            </div>
            <button class="btn-primary" style="background:var(--bg-tertiary); color:var(--text-primary); box-shadow:none;" onclick="changePassword()">Aggiorna password</button>
        </div>
    </div>
</div>

<!-- FOLDER MODAL -->
<div class="modal-overlay" id="folderModal" style="display:none;" onclick="if(event.target===this) closeModal('folderModal')">
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="folderModalTitle">📁 Nuova cartella</h3>
            <div class="modal-close" onclick="closeModal('folderModal')">✕</div>
        </div>
        <div style="text-align:center; margin-bottom:16px;">
            <div class="editor-emoji-pick" onclick="toggleFolderEmojiPicker()" id="folderEmojiDisplay" style="font-size:40px;">📁</div>
            <div class="emoji-grid" id="folderEmojiGrid" style="display:none;"></div>
        </div>
        <div class="form-group">
            <label>Nome cartella</label>
            <input type="text" id="folderName" class="form-input" placeholder="Es. Lavoro, Idee, Progetti...">
        </div>
        <div class="form-group">
            <label>Colore</label>
            <div class="color-grid" id="folderColorGrid"></div>
        </div>
        <input type="hidden" id="folderEditId" value="">
        <button class="btn-primary" onclick="saveFolder()">Salva cartella</button>
        <button class="ctx-item danger" id="deleteFolderBtn" style="display:none; width:100%; justify-content:center; margin-top:8px;" onclick="deleteFolder()">Elimina cartella</button>
    </div>
</div>

<!-- CONTEXT MENU -->
<div class="ctx-menu" id="ctxMenu" style="display:none;"></div>

<script src="assets/js/app.js?v=2"></script>
</body>
</html>
