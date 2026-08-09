<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = currentUser();
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM notes WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user['id']]);
$note = $stmt->fetch();
if (!$note) { header('Location: index.php'); exit; }

$folders = $db->prepare("SELECT * FROM folders WHERE user_id = ? ORDER BY name");
$folders->execute([$user['id']]);
$folders = $folders->fetchAll();
?>
<!DOCTYPE html>
<html lang="it" data-theme="<?= sanitize($user['theme']) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= sanitize($note['title']) ?: 'Senza titolo' ?> · NoteFlow</title>
<link rel="stylesheet" href="assets/css/themes.css?v=2">
<link rel="stylesheet" href="assets/css/app.css?v=2">
<style>
.editor-page-wrap { display:flex; flex-direction:column; height:100vh; }
.editor-topbar { height:56px; display:flex; align-items:center; padding:0 18px; gap:10px; border-bottom:1px solid var(--border); flex-shrink:0; }
.editor-topbar .back-btn { display:flex; align-items:center; gap:6px; font-size:13px; font-weight:700; color:var(--text-secondary); padding:7px 12px; border-radius:9px; transition:all 0.15s; }
.editor-topbar .back-btn:hover { background:var(--bg-hover); color:var(--text-primary); }
.editor-topbar-actions { margin-left:auto; display:flex; gap:8px; align-items:center; }
</style>
</head>
<body>
<div class="blob-field"><div class="blob blob1" style="opacity:0.15;"></div></div>

<div class="editor-page-wrap">
    <div class="editor-topbar">
        <a href="index.php" class="back-btn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Tutte le note
        </a>
        <div class="editor-topbar-actions">
            <button class="icon-btn" onclick="toggleFavorite()" id="favBtn" title="Preferiti">⭐</button>
            <button class="icon-btn" onclick="openMoveModal()" title="Sposta in cartella">📁</button>
            <button class="icon-btn" onclick="openHistoryPanel()" title="Cronologia">🕐</button>
            <button class="icon-btn" onclick="printNote()" title="Stampa / PDF">🖨️</button>
            <button class="icon-btn" onclick="showMoreMenu(event)" title="Altro">⋯</button>
        </div>
    </div>

    <div class="editor-wrapper">
        <!-- TOOLBAR -->
        <div class="editor-toolbar">
            <div class="toolbar-group">
                <select class="tb-select" onchange="applyBlock(this.value)">
                    <option value="p">Testo</option>
                    <option value="h1">Titolo 1</option>
                    <option value="h2">Titolo 2</option>
                    <option value="h3">Titolo 3</option>
                    <option value="blockquote">Citazione</option>
                    <option value="pre">Codice</option>
                </select>
            </div>
            <div class="toolbar-group">
                <button class="tb-btn" onclick="cmd('bold')" title="Grassetto (Ctrl+B)"><b>B</b></button>
                <button class="tb-btn" onclick="cmd('italic')" title="Corsivo (Ctrl+I)"><i>I</i></button>
                <button class="tb-btn" onclick="cmd('underline')" title="Sottolineato (Ctrl+U)"><u>U</u></button>
                <button class="tb-btn" onclick="cmd('strikeThrough')" title="Barrato"><s>S</s></button>
                <button class="tb-btn" onclick="wrapSelection('mark')" title="Evidenzia">🖍️</button>
                <button class="tb-btn" onclick="wrapSelection('code')" title="Codice inline">&lt;/&gt;</button>
            </div>
            <div class="toolbar-group">
                <button class="tb-btn" onclick="cmd('insertUnorderedList')" title="Elenco puntato">•≡</button>
                <button class="tb-btn" onclick="cmd('insertOrderedList')" title="Elenco numerato">1≡</button>
                <button class="tb-btn" onclick="insertChecklist()" title="Checklist">☑️</button>
            </div>
            <div class="toolbar-group">
                <button class="tb-btn" onclick="cmd('justifyLeft')" title="Allinea sinistra">⟸</button>
                <button class="tb-btn" onclick="cmd('justifyCenter')" title="Centra">☰</button>
                <button class="tb-btn" onclick="cmd('justifyRight')" title="Allinea destra">⟹</button>
            </div>
            <div class="toolbar-group">
                <button class="tb-btn" onclick="insertLink()" title="Inserisci link">🔗</button>
                <button class="tb-btn" onclick="insertTable()" title="Tabella">▦</button>
                <button class="tb-btn" onclick="insertDivider()" title="Divisore">➖</button>
                <button class="tb-btn" onclick="insertCallout()" title="Riquadro nota">💬</button>
            </div>
            <div class="toolbar-group">
                <button class="tb-btn" onclick="cmd('undo')" title="Annulla (Ctrl+Z)">↶</button>
                <button class="tb-btn" onclick="cmd('redo')" title="Ripeti (Ctrl+Y)">↷</button>
            </div>
            <div class="toolbar-group" style="border-right:none;">
                <input type="color" id="textColorPicker" style="width:32px; height:32px; border:none; border-radius:8px; cursor:pointer; background:none;" onchange="applyTextColor(this.value)" title="Colore testo">
            </div>
        </div>

        <!-- COVER -->
        <div class="editor-cover" id="editorCover" style="background:<?= $note['cover_color'] ? sanitize($note['cover_color']) : 'linear-gradient(135deg, var(--accent-soft), var(--bg-tertiary))' ?>; display:<?= $note['cover_color'] ? 'flex' : 'none' ?>;">
            <div class="editor-cover-actions">
                <div class="cover-btn" onclick="openCoverPicker()">🎨 Cambia copertina</div>
                <div class="cover-btn" onclick="removeCover()">✕ Rimuovi</div>
            </div>
        </div>

        <!-- BODY -->
        <div class="editor-body">
            <div class="editor-inner">
                <div class="editor-emoji-pick" onclick="toggleEditorEmojiPicker()" id="noteEmojiDisplay"><?= $note['emoji'] ?: '📝' ?></div>
                <div class="emoji-grid" id="noteEmojiGrid" style="display:none;"></div>

                <div id="coverAddBtn" style="display:<?= $note['cover_color'] ? 'none' : 'inline-flex' ?>; gap:6px; align-items:center; font-size:12.5px; color:var(--text-tertiary); cursor:pointer; margin-bottom:10px;" onclick="openCoverPicker()">
                    🖼️ Aggiungi copertina
                </div>

                <input type="text" class="editor-title" id="noteTitle" placeholder="Senza titolo" value="<?= sanitize($note['title']) ?>">

                <div class="editor-meta">
                    <span>📅 <?= date('d/m/Y', strtotime($note['created_at'])) ?></span>
                    <span>✏️ <span id="wordCount"><?= (int)$note['word_count'] ?></span> parole</span>
                    <span>⏱️ <span id="readTime">1</span> min lettura</span>
                    <span id="folderTag" style="display:none;"></span>
                </div>

                <div class="editor-content" id="editorContent" contenteditable="true" data-placeholder="Scrivi '/' per i comandi, oppure inizia a digitare..."><?= $note['content'] ?></div>
            </div>
        </div>
    </div>
</div>

<div class="editor-footer-status" id="saveStatus">
    <div class="save-dot"></div> Tutto salvato
</div>

<!-- SLASH MENU -->
<div class="slash-menu" id="slashMenu" style="display:none;"></div>

<!-- TOAST -->
<div class="toast" id="toast"></div>

<!-- MOVE TO FOLDER MODAL -->
<div class="modal-overlay" id="moveModal" style="display:none;" onclick="if(event.target===this) closeModal('moveModal')">
    <div class="modal-box">
        <div class="modal-header"><h3>📁 Sposta in cartella</h3><div class="modal-close" onclick="closeModal('moveModal')">✕</div></div>
        <div id="moveFolderList" style="display:flex; flex-direction:column; gap:6px;">
            <div class="folder-item" onclick="moveToFolder(null)"><span>🚫</span><span>Nessuna cartella</span></div>
            <?php foreach ($folders as $f): ?>
            <div class="folder-item" onclick="moveToFolder(<?= $f['id'] ?>)"><span><?= $f['emoji'] ?></span><span><?= sanitize($f['name']) ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- COVER PICKER MODAL -->
<div class="modal-overlay" id="coverModal" style="display:none;" onclick="if(event.target===this) closeModal('coverModal')">
    <div class="modal-box">
        <div class="modal-header"><h3>🖼️ Scegli una copertina</h3><div class="modal-close" onclick="closeModal('coverModal')">✕</div></div>
        <div class="color-grid" id="coverGradients" style="display:grid; grid-template-columns:repeat(4,1fr); gap:10px;"></div>
    </div>
</div>

<!-- HISTORY PANEL -->
<div class="modal-overlay" id="historyModal" style="display:none;" onclick="if(event.target===this) closeModal('historyModal')">
    <div class="modal-box wide">
        <div class="modal-header"><h3>🕐 Cronologia versioni</h3><div class="modal-close" onclick="closeModal('historyModal')">✕</div></div>
        <div id="historyList" style="display:flex; flex-direction:column; gap:8px; max-height:400px; overflow-y:auto;"></div>
    </div>
</div>

<!-- LINK MODAL -->
<div class="modal-overlay" id="linkModal" style="display:none;" onclick="if(event.target===this) closeModal('linkModal')">
    <div class="modal-box">
        <div class="modal-header"><h3>🔗 Inserisci link</h3><div class="modal-close" onclick="closeModal('linkModal')">✕</div></div>
        <div class="form-group"><label>Testo da mostrare</label><input type="text" id="linkText" class="form-input" placeholder="Testo del link"></div>
        <div class="form-group"><label>URL</label><input type="text" id="linkUrl" class="form-input" placeholder="https://..."></div>
        <button class="btn-primary" onclick="confirmInsertLink()">Inserisci</button>
    </div>
</div>

<!-- CTX MENU (more) -->
<div class="ctx-menu" id="moreMenu" style="display:none;"></div>

<input type="hidden" id="noteId" value="<?= $note['id'] ?>">
<input type="hidden" id="isFavorite" value="<?= $note['is_favorite'] ?>">

<script src="assets/js/editor.js?v=2"></script>
</body>
</html>
