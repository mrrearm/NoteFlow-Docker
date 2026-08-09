// ============================================
// NOTEFLOW EDITOR - Logica avanzata
// ============================================

const noteId = document.getElementById('noteId').value;
const editorContent = document.getElementById('editorContent');
const noteTitle = document.getElementById('noteTitle');
const saveStatus = document.getElementById('saveStatus');
let saveTimeout = null;
let isFavorite = document.getElementById('isFavorite').value === '1';

const EMOJIS = ['📝','📌','📎','📚','💡','🎯','🚀','⭐','❤️','🔥','✨','🎨','🎵','🎮','💰','📊','📅','✅','🌟','🌈','🍕','☕','🌙','☀️','🏆','💻','📱','🔔','🎁','🌸','🐱','🐶','🌍','⚡','🧠','🔑','📷','🎬','🏠','✈️','🧾','📈','🧩','🛠️','🎓','🧘','🏃','🎲'];

const COVER_GRADIENTS = [
    'linear-gradient(135deg, #667eea, #764ba2)',
    'linear-gradient(135deg, #f093fb, #f5576c)',
    'linear-gradient(135deg, #4facfe, #00f2fe)',
    'linear-gradient(135deg, #43e97b, #38f9d7)',
    'linear-gradient(135deg, #fa709a, #fee140)',
    'linear-gradient(135deg, #30cfd0, #330867)',
    'linear-gradient(135deg, #a8edea, #fed6e3)',
    'linear-gradient(135deg, #ff9a9e, #fecfef)',
    'linear-gradient(135deg, #0ea5e9, #16a34a)',
    'linear-gradient(135deg, #f97316, #e11d74)',
    'linear-gradient(135deg, #1e293b, #6366f1)',
    'linear-gradient(135deg, #000000, #434343)',
];

const SLASH_COMMANDS = [
    { group: 'Base', icon: '📄', title: 'Testo', desc: 'Paragrafo semplice', action: () => applyBlock('p') },
    { group: 'Base', icon: 'H1', title: 'Titolo 1', desc: 'Titolo grande', action: () => applyBlock('h1') },
    { group: 'Base', icon: 'H2', title: 'Titolo 2', desc: 'Titolo medio', action: () => applyBlock('h2') },
    { group: 'Base', icon: 'H3', title: 'Titolo 3', desc: 'Titolo piccolo', action: () => applyBlock('h3') },
    { group: 'Liste', icon: '•', title: 'Elenco puntato', desc: 'Lista semplice', action: () => document.execCommand('insertUnorderedList') },
    { group: 'Liste', icon: '1.', title: 'Elenco numerato', desc: 'Lista ordinata', action: () => document.execCommand('insertOrderedList') },
    { group: 'Liste', icon: '☑️', title: 'Checklist', desc: 'Lista di cose da fare', action: () => insertChecklist() },
    { group: 'Blocchi', icon: '❝', title: 'Citazione', desc: 'Blocco citazione', action: () => applyBlock('blockquote') },
    { group: 'Blocchi', icon: '</>', title: 'Codice', desc: 'Blocco di codice', action: () => applyBlock('pre') },
    { group: 'Blocchi', icon: '💬', title: 'Callout', desc: 'Riquadro evidenziato', action: () => insertCallout() },
    { group: 'Blocchi', icon: '➖', title: 'Divisore', desc: 'Linea separatrice', action: () => insertDivider() },
    { group: 'Blocchi', icon: '▦', title: 'Tabella', desc: 'Tabella 3x3', action: () => insertTable() },
    { group: 'Inserisci', icon: '🔗', title: 'Link', desc: 'Collegamento ipertestuale', action: () => insertLink() },
    { group: 'Inserisci', icon: '🖼️', title: 'Immagine (URL)', desc: 'Incolla link immagine', action: () => insertImage() },
    { group: 'Inserisci', icon: '📅', title: 'Data odierna', desc: 'Inserisci data corrente', action: () => insertDate() },
];

// ---------- INIT ----------
document.addEventListener('DOMContentLoaded', () => {
    updateWordCount();
    document.getElementById('favBtn').style.color = isFavorite ? 'var(--accent)' : '';

    editorContent.addEventListener('input', handleEditorInput);
    noteTitle.addEventListener('input', scheduleSave);

    editorContent.addEventListener('keydown', handleSlashKeydown);
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.slash-menu') && !e.target.closest('#editorContent')) hideSlashMenu();
        if (!e.target.closest('.ctx-menu')) document.getElementById('moreMenu').style.display = 'none';
    });

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); saveNote(); }
        if (e.key === 'Escape') { closeAllModals(); hideSlashMenu(); }
    });
});

// ---------- SAVE LOGIC ----------
function scheduleSave() {
    saveStatus.innerHTML = '<div class="save-dot" style="background:var(--warning);"></div> Modifiche non salvate';
    clearTimeout(saveTimeout);
    saveTimeout = setTimeout(saveNote, 900);
}

function handleEditorInput() {
    updateWordCount();
    scheduleSave();
}

function updateWordCount() {
    const text = editorContent.innerText.trim();
    const words = text ? text.split(/\s+/).length : 0;
    document.getElementById('wordCount').textContent = words;
    document.getElementById('readTime').textContent = Math.max(1, Math.round(words / 200));
}

async function saveNote() {
    saveStatus.innerHTML = '<div class="save-dot" style="background:var(--accent); animation:none;"></div> Salvataggio...';
    const emoji = document.getElementById('noteEmojiDisplay').textContent;
    const res = await fetch('api/notes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action: 'update', id: noteId,
            title: noteTitle.value || 'Senza titolo',
            content: editorContent.innerHTML,
            emoji
        })
    });
    const data = await res.json();
    if (data.success) {
        saveStatus.innerHTML = '<div class="save-dot"></div> Tutto salvato';
        document.title = (noteTitle.value || 'Senza titolo') + ' · NoteFlow';
    } else {
        saveStatus.innerHTML = '<div class="save-dot" style="background:var(--danger);"></div> Errore salvataggio';
    }
}

// ---------- TOOLBAR COMMANDS ----------
function cmd(command, value = null) {
    editorContent.focus();
    document.execCommand(command, false, value);
    scheduleSave();
}

function applyBlock(tag) {
    editorContent.focus();
    document.execCommand('formatBlock', false, tag === 'p' ? 'p' : tag);
    scheduleSave();
}

function wrapSelection(tag) {
    editorContent.focus();
    const sel = window.getSelection();
    if (!sel.rangeCount || sel.isCollapsed) return;
    const range = sel.getRangeAt(0);
    const wrapper = document.createElement(tag);
    try {
        range.surroundContents(wrapper);
    } catch (e) {
        const content = range.extractContents();
        wrapper.appendChild(content);
        range.insertNode(wrapper);
    }
    scheduleSave();
}

function applyTextColor(color) {
    editorContent.focus();
    document.execCommand('foreColor', false, color);
    scheduleSave();
}

function insertChecklist() {
    editorContent.focus();
    const html = `<div style="display:flex; align-items:center; gap:8px; margin:4px 0;"><input type="checkbox" onclick="this.parentElement.style.opacity=this.checked?'0.5':'1'; this.parentElement.style.textDecoration=this.checked?'line-through':'none';"><span contenteditable="true" style="flex:1;">Nuova attività</span></div><p><br></p>`;
    document.execCommand('insertHTML', false, html);
    scheduleSave();
}

function insertDivider() {
    editorContent.focus();
    document.execCommand('insertHTML', false, '<hr><p><br></p>');
    scheduleSave();
}

function insertCallout() {
    editorContent.focus();
    document.execCommand('insertHTML', false, `<div class="callout">💡<span contenteditable="true" style="flex:1;">Scrivi qui una nota importante...</span></div><p><br></p>`);
    scheduleSave();
}

function insertTable() {
    editorContent.focus();
    let html = '<table><tbody>';
    for (let r = 0; r < 3; r++) {
        html += '<tr>';
        for (let c = 0; c < 3; c++) {
            html += r === 0 ? '<th contenteditable="true">Intestazione</th>' : '<td contenteditable="true">Cella</td>';
        }
        html += '</tr>';
    }
    html += '</tbody></table><p><br></p>';
    document.execCommand('insertHTML', false, html);
    scheduleSave();
}

function insertDate() {
    editorContent.focus();
    const d = new Date().toLocaleDateString('it-IT', { day: 'numeric', month: 'long', year: 'numeric' });
    document.execCommand('insertHTML', false, `<strong>${d}</strong>&nbsp;`);
    scheduleSave();
}

function insertImage() {
    const url = prompt('Incolla il link dell\'immagine:');
    if (url) {
        editorContent.focus();
        document.execCommand('insertHTML', false, `<img src="${url}" alt="immagine"><p><br></p>`);
        scheduleSave();
    }
}

let savedRange = null;
function insertLink() {
    const sel = window.getSelection();
    if (sel.rangeCount) savedRange = sel.getRangeAt(0).cloneRange();
    document.getElementById('linkText').value = sel.toString() || '';
    document.getElementById('linkUrl').value = '';
    document.getElementById('linkModal').style.display = 'flex';
}
function confirmInsertLink() {
    const text = document.getElementById('linkText').value.trim() || document.getElementById('linkUrl').value;
    let url = document.getElementById('linkUrl').value.trim();
    if (!url) return showToast('Inserisci un URL', '⚠️');
    if (!/^https?:\/\//i.test(url)) url = 'https://' + url;
    editorContent.focus();
    if (savedRange) {
        const sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(savedRange);
    }
    document.execCommand('insertHTML', false, `<a href="${url}" target="_blank" rel="noopener">${escapeHtml(text)}</a>&nbsp;`);
    closeModal('linkModal');
    scheduleSave();
}

// ---------- SLASH MENU ----------
let slashActive = false, slashIndex = 0, slashFiltered = SLASH_COMMANDS;

function handleSlashKeydown(e) {
    if (e.key === '/' && !slashActive) {
        setTimeout(() => showSlashMenu(), 10);
    }
    if (slashActive) {
        if (e.key === 'ArrowDown') { e.preventDefault(); slashIndex = Math.min(slashIndex + 1, slashFiltered.length - 1); renderSlashMenu(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); slashIndex = Math.max(slashIndex - 1, 0); renderSlashMenu(); }
        else if (e.key === 'Enter') { e.preventDefault(); executeSlash(slashIndex); }
        else if (e.key === 'Escape') { hideSlashMenu(); }
        else if (e.key === 'Backspace') { setTimeout(() => filterSlash(), 10); }
        else if (e.key.length === 1) { setTimeout(() => filterSlash(), 10); }
    }
}

function getCaretCoords() {
    const sel = window.getSelection();
    if (!sel.rangeCount) return { x: 100, y: 100 };
    const range = sel.getRangeAt(0).cloneRange();
    range.collapse(true);
    const rect = range.getClientRects()[0];
    if (!rect) {
        const rect2 = editorContent.getBoundingClientRect();
        return { x: rect2.left, y: rect2.top + 30 };
    }
    return { x: rect.left, y: rect.bottom };
}

function showSlashMenu() {
    slashActive = true;
    slashIndex = 0;
    slashFiltered = SLASH_COMMANDS;
    renderSlashMenu();
    const menu = document.getElementById('slashMenu');
    const coords = getCaretCoords();
    menu.style.left = Math.min(coords.x, window.innerWidth - 300) + 'px';
    menu.style.top = (coords.y + window.scrollY + 6) + 'px';
    menu.style.display = 'block';
}

function filterSlash() {
    const sel = window.getSelection();
    if (!sel.rangeCount) return hideSlashMenu();
    const node = sel.anchorNode;
    const text = node && node.textContent ? node.textContent : '';
    const cursorPos = sel.anchorOffset;
    const beforeCursor = text.slice(0, cursorPos);
    const match = beforeCursor.match(/\/([a-zA-Zàèéìòù]*)$/);
    if (!match) return hideSlashMenu();
    const query = match[1].toLowerCase();
    slashFiltered = SLASH_COMMANDS.filter(c => c.title.toLowerCase().includes(query));
    slashIndex = 0;
    if (slashFiltered.length === 0) return hideSlashMenu();
    renderSlashMenu();
}

function renderSlashMenu() {
    const menu = document.getElementById('slashMenu');
    let html = '';
    let lastGroup = '';
    slashFiltered.forEach((c, i) => {
        if (c.group !== lastGroup) {
            html += `<div class="slash-group-label">${c.group}</div>`;
            lastGroup = c.group;
        }
        html += `<div class="slash-item ${i === slashIndex ? 'selected' : ''}" onmousedown="event.preventDefault(); executeSlash(${i})">
            <div class="slash-icon">${c.icon}</div>
            <div class="slash-text"><strong>${c.title}</strong><span>${c.desc}</span></div>
        </div>`;
    });
    menu.innerHTML = html;
}

function executeSlash(index) {
    const command = slashFiltered[index];
    if (!command) return hideSlashMenu();

    // Rimuovi la "/" e testo digitato dopo
    const sel = window.getSelection();
    if (sel.rangeCount) {
        const node = sel.anchorNode;
        const text = node && node.textContent ? node.textContent : '';
        const cursorPos = sel.anchorOffset;
        const beforeCursor = text.slice(0, cursorPos);
        const match = beforeCursor.match(/\/([a-zA-Zàèéìòù]*)$/);
        if (match && node.nodeType === 3) {
            const start = match.index;
            node.textContent = text.slice(0, start) + text.slice(cursorPos);
            const range = document.createRange();
            range.setStart(node, start);
            range.collapse(true);
            sel.removeAllRanges();
            sel.addRange(range);
        }
    }

    hideSlashMenu();
    command.action();
}

function hideSlashMenu() {
    slashActive = false;
    document.getElementById('slashMenu').style.display = 'none';
}

// ---------- EMOJI PICKER ----------
function toggleEditorEmojiPicker() {
    const grid = document.getElementById('noteEmojiGrid');
    if (grid.style.display === 'none') {
        grid.innerHTML = EMOJIS.map(e => `<div class="emoji-opt" onclick="selectNoteEmoji('${e}')">${e}</div>`).join('');
        grid.style.display = 'grid';
    } else grid.style.display = 'none';
}
function selectNoteEmoji(e) {
    document.getElementById('noteEmojiDisplay').textContent = e;
    document.getElementById('noteEmojiGrid').style.display = 'none';
    scheduleSave();
}

// ---------- COVER ----------
function openCoverPicker() {
    document.getElementById('coverGradients').innerHTML = COVER_GRADIENTS.map(g =>
        `<div style="height:50px; border-radius:10px; cursor:pointer; background:${g};" onclick="applyCover('${g}')"></div>`).join('');
    document.getElementById('coverModal').style.display = 'flex';
}
async function applyCover(gradient) {
    document.getElementById('editorCover').style.background = gradient;
    document.getElementById('editorCover').style.display = 'flex';
    document.getElementById('coverAddBtn').style.display = 'none';
    await fetch('api/notes.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ action: 'update_meta', id: noteId, field: 'cover_color', value: gradient }) });
    closeModal('coverModal');
    showToast('Copertina aggiornata', '🖼️');
}
async function removeCover() {
    document.getElementById('editorCover').style.display = 'none';
    document.getElementById('coverAddBtn').style.display = 'inline-flex';
    await fetch('api/notes.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ action: 'update_meta', id: noteId, field: 'cover_color', value: '' }) });
}

// ---------- FAVORITE ----------
async function toggleFavorite() {
    isFavorite = !isFavorite;
    document.getElementById('favBtn').style.color = isFavorite ? 'var(--accent)' : '';
    await fetch('api/notes.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ action: 'toggle', id: noteId, field: 'is_favorite' }) });
    showToast(isFavorite ? 'Aggiunta ai preferiti' : 'Rimossa dai preferiti', '⭐');
}

// ---------- MOVE TO FOLDER ----------
function openMoveModal() { document.getElementById('moveModal').style.display = 'flex'; }
async function moveToFolder(folderId) {
    await fetch('api/notes.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ action: 'update_meta', id: noteId, field: 'folder_id', value: folderId || '' }) });
    closeModal('moveModal');
    showToast('Nota spostata', '📁');
}

// ---------- MORE MENU ----------
function showMoreMenu(e) {
    e.stopPropagation();
    const menu = document.getElementById('moreMenu');
    menu.innerHTML = `
        <div class="ctx-item" onclick="duplicateNote()">📋 Duplica nota</div>
        <div class="ctx-item" onclick="archiveNote()">🗄️ Archivia</div>
        <div class="ctx-sep"></div>
        <div class="ctx-item danger" onclick="trashNote()">🗑️ Sposta nel cestino</div>`;
    menu.style.display = 'block';
    const rect = e.target.getBoundingClientRect();
    menu.style.left = Math.min(rect.left, window.innerWidth - 210) + 'px';
    menu.style.top = (rect.bottom + 6) + 'px';
}
async function duplicateNote() {
    const res = await fetch('api/notes.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ action: 'duplicate', id: noteId }) }).then(r => r.json());
    if (res.id) window.location.href = 'editor.php?id=' + res.id;
}
async function archiveNote() {
    await fetch('api/notes.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ action: 'archive', id: noteId }) });
    showToast('Nota archiviata', '🗄️');
    setTimeout(() => window.location.href = 'index.php', 700);
}
async function trashNote() {
    await fetch('api/notes.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ action: 'trash', id: noteId }) });
    showToast('Spostata nel cestino', '🗑️');
    setTimeout(() => window.location.href = 'index.php', 700);
}

// ---------- HISTORY (versione semplice basata su updated_at) ----------
async function api(url, method = 'GET', data = null) {
    const opts = { method, headers: {} };
    if (data) {
        opts.headers['Content-Type'] = 'application/x-www-form-urlencoded';
        opts.body = new URLSearchParams(data).toString();
    }
    const res = await fetch(url, opts);
    return res.json();
}

async function openHistoryPanel() {
    const noteId = document.getElementById('noteId').value;
    const list = document.getElementById('historyList');
    list.innerHTML = `<p style="color:var(--text-tertiary); font-size:13px; text-align:center; padding:20px;">Caricamento...</p>`;
    document.getElementById('historyModal').style.display = 'flex';

    const res = await api(`api/notes.php?action=versions&id=${noteId}`);
    const versions = res.versions || [];

    if (versions.length === 0) {
        list.innerHTML = `<p style="color:var(--text-tertiary); font-size:13px; text-align:center; padding:30px;">📌 Nessuna versione precedente ancora. Le versioni si salvano automaticamente ad ogni modifica sostanziale.</p>`;
        return;
    }

    list.innerHTML = versions.map(v => {
        const d = new Date(v.created_at);
        const dateStr = d.toLocaleDateString('it-IT') + ' ' + d.toLocaleTimeString('it-IT', {hour:'2-digit', minute:'2-digit'});
        return `
        <div style="padding:12px; border:1px solid var(--border); border-radius:10px; display:flex; justify-content:space-between; align-items:center; gap:10px;">
            <div style="min-width:0;">
                <div style="font-weight:700; font-size:13px; margin-bottom:2px;">${escapeHtml(v.title)}</div>
                <div style="font-size:11.5px; color:var(--text-tertiary); margin-bottom:4px;">${dateStr}</div>
                <div style="font-size:12px; color:var(--text-secondary); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${escapeHtml(v.preview)}</div>
            </div>
            <button class="ctx-item" style="flex-shrink:0;" onclick="restoreVersion(${v.id})">↩️ Ripristina</button>
        </div>`;
    }).join('');
}

async function restoreVersion(versionId) {
    if (!confirm('Ripristinare questa versione? La versione attuale verrà salvata in cronologia prima di essere sostituita.')) return;
    const noteId = document.getElementById('noteId').value;
    await api('api/notes.php', 'POST', { action: 'restore_version', id: noteId, version_id: versionId });
    showToast('Versione ripristinata', '↩️');
    closeModal('historyModal');
    location.reload();
}

function escapeHtml(s) {
    const d = document.createElement('div');
    d.textContent = s || '';
    return d.innerHTML;
}

// ---------- PRINT ----------
function printNote() {
    if (window.AndroidNative && window.AndroidNative.printCurrentPage) {
        window.AndroidNative.printCurrentPage();
    } else {
        window.print();
    }
}

// ---------- UTILS ----------
function closeModal(id) { document.getElementById(id).style.display = 'none'; }
function closeAllModals() { document.querySelectorAll('.modal-overlay').forEach(m => m.style.display = 'none'); }
function escapeHtml(str) { const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }
function showToast(msg, icon = '✅') {
    const t = document.getElementById('toast');
    t.innerHTML = `<span>${icon}</span> <span>${msg}</span>`;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2500);
}

// Autosave su chiusura pagina
window.addEventListener('beforeunload', () => {
    if (saveTimeout) { clearTimeout(saveTimeout); saveNote(); }
});
