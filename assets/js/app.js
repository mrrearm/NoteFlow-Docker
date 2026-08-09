// ============================================
// NOTEFLOW - APP LOGIC
// ============================================

const THEMES = [
    { id: 'aurora-light', label: 'Aurora', colors: ['#fbfbfe','#6366f1','#a855f7'] },
    { id: 'aurora-dark', label: 'Aurora Dark', colors: ['#131320','#818cf8','#c084fc'] },
    { id: 'forest-light', label: 'Foresta', colors: ['#fafdf9','#16a34a','#65a30d'] },
    { id: 'forest-dark', label: 'Foresta Dark', colors: ['#0e1712','#4ade80','#a3e635'] },
    { id: 'sunset-light', label: 'Tramonto', colors: ['#fffaf7','#f97316','#ec4899'] },
    { id: 'sunset-dark', label: 'Tramonto Dark', colors: ['#1c1210','#fb923c','#f472b6'] },
    { id: 'ocean-light', label: 'Oceano', colors: ['#f7fcff','#0ea5e9','#06b6d4'] },
    { id: 'ocean-dark', label: 'Oceano Dark', colors: ['#071620','#38bdf8','#22d3ee'] },
    { id: 'rose-light', label: 'Rosa', colors: ['#fffafb','#e11d74','#a855f7'] },
    { id: 'midnight-dark', label: 'Midnight', colors: ['#000000','#ffffff','#a3a3a3'] },
];

const EMOJIS = ['📝','📌','📎','📚','💡','🎯','🚀','⭐','❤️','🔥','✨','🎨','🎵','🎮','💰','📊','📅','✅','🌟','🌈','🍕','☕','🌙','☀️','🏆','💻','📱','🔔','🎁','🌸','🐱','🐶','🌍','⚡','🧠','🔑','📷','🎬','🏠','✈️'];

const COLORS = ['#6366f1','#8b5cf6','#a855f7','#ec4899','#e11d74','#f97316','#eab308','#16a34a','#0ea5e9','#06b6d4','#64748b','#1e293b'];

let currentFilter = 'all';
let currentFolder = null;
let currentView = localStorage.getItem('nf_view') || 'grid';
let searchTimeout = null;
let allNotes = [];

document.addEventListener('DOMContentLoaded', () => {
    setView(currentView);
    loadNotes();
    document.addEventListener('keydown', (e) => {
        if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
            e.preventDefault();
            document.getElementById('searchInput')?.focus();
        }
        if (e.key === 'Escape') closeAllModals();
    });
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.ctx-menu')) document.getElementById('ctxMenu').style.display = 'none';
    });
});

// ---------- API HELPERS ----------
async function api(url, method = 'GET', data = null) {
    const opts = { method, headers: {} };
    if (data) {
        opts.headers['Content-Type'] = 'application/x-www-form-urlencoded';
        opts.body = new URLSearchParams(data).toString();
    }
    const res = await fetch(url, opts);
    const text = await res.text();
    try {
        return JSON.parse(text);
    } catch (err) {
        console.error('Risposta non JSON valida da', url, ':', text.substring(0, 500));
        return { error: 'Risposta del server non valida', notes: [], folders: [] };
    }
}

function showToast(msg, icon = '✅') {
    const t = document.getElementById('toast');
    t.innerHTML = `<span>${icon}</span> <span>${msg}</span>`;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2500);
}

// ---------- SIDEBAR / NAV ----------
function downloadBackup() {
    showToast('Preparazione backup in corso...', '💾');
    window.location.href = 'backup.php';
}

async function uploadBackupFile(file) {
    if (!file) return;
    showToast('Importazione in corso...', '📥');
    const formData = new FormData();
    formData.append('backup', file);
    try {
        const res = await fetch('import_backup.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.error) {
            showToast(data.error, '⚠️');
        } else {
            const parts = [];
            if (data.notes_imported > 0) parts.push(data.notes_imported + ' nuove');
            if (data.notes_overwritten > 0) parts.push(data.notes_overwritten + ' aggiornate');
            showToast('Importazione completata: ' + (parts.join(', ') || 'nessuna nota') + ' note', '✅');
            loadNotes();
        }
    } catch (e) {
        showToast('Errore durante l\'importazione', '⚠️');
    }
}

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const reopenBtn = document.getElementById('sidebarReopenBtn');
    sidebar.classList.toggle('collapsed');
    reopenBtn?.classList.toggle('visible', sidebar.classList.contains('collapsed'));
}
function toggleSidebarMobile() {
    document.getElementById('sidebar').classList.toggle('mobile-open');
}

function setFilter(filter, el) {
    currentFilter = filter;
    currentFolder = null;
    document.querySelectorAll('.nav-item[data-filter]').forEach(n => n.classList.remove('active'));
    document.querySelectorAll('.folder-item').forEach(n => n.classList.remove('active'));
    el.classList.add('active');
    const titles = { all: 'Tutte le note', favorites: '⭐ Preferiti', archived: '🗄️ Archiviate', trashed: '🗑️ Cestino' };
    document.getElementById('viewTitle').textContent = titles[filter] || 'Note';
    document.getElementById('heroWelcome').style.display = filter === 'all' ? '' : 'none';
    document.getElementById('btnEmptyTrash').style.display = filter === 'trashed' ? '' : 'none';
    document.getElementById('sidebar')?.classList.remove('mobile-open');
    loadNotes();
}

async function confirmEmptyTrash() {
    if (!confirm('Eliminare definitivamente tutte le note nel cestino? Questa azione non può essere annullata.')) return;
    await api('api/notes.php', 'POST', { action: 'empty_trash' });
    showToast('Cestino svuotato', '🗑️');
    loadNotes();
}

function setFolder(id, el) {
    currentFilter = 'all';
    currentFolder = id;
    document.querySelectorAll('.nav-item[data-filter]').forEach(n => n.classList.remove('active'));
    document.querySelectorAll('.folder-item').forEach(n => n.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('viewTitle').textContent = el.querySelector('span:nth-child(2)').textContent;
    document.getElementById('heroWelcome').style.display = 'none';
    loadNotes();
}

function handleSearch(val) {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => loadNotes(val), 300);
}

function setView(view) {
    currentView = view;
    localStorage.setItem('nf_view', view);
    document.getElementById('btnGrid')?.classList.toggle('active', view === 'grid');
    document.getElementById('btnList')?.classList.toggle('active', view === 'list');
    renderNotes(allNotes);
}

// ---------- LOAD & RENDER NOTES ----------
async function loadNotes(search = '') {
    const params = new URLSearchParams({ action: 'list', filter: currentFilter, search });
    if (currentFolder) params.set('folder_id', currentFolder);
    const res = await api('api/notes.php?' + params.toString());
    allNotes = res.notes || [];
    renderNotes(allNotes);
    refreshCounts();
}

async function refreshCounts() {
    const res = await api('api/notes.php?action=stats');
    if (res.stats) {
        document.getElementById('countAll').textContent = res.stats.total || 0;
        document.getElementById('countFav').textContent = res.stats.favorites || 0;
        document.getElementById('countArc').textContent = res.stats.archived || 0;
        document.getElementById('countTrash').textContent = res.stats.trashed || 0;
    }
}

function renderNotes(notes) {
    const container = document.getElementById('notesContainer');
    container.className = currentView === 'grid' ? 'notes-grid' : 'notes-list';

    if (notes.length === 0) {
        const emptyMsgs = {
            all: ['📭', 'Nessuna nota qui', 'Crea la tua prima nota e inizia a scrivere!'],
            favorites: ['⭐', 'Nessun preferito', 'Aggiungi note ai preferiti per trovarle qui.'],
            archived: ['🗄️', 'Nessuna nota archiviata', 'Le note archiviate appariranno qui.'],
            trashed: ['🗑️', 'Il cestino è vuoto', 'Le note eliminate appariranno qui per 30 giorni.']
        };
        const [emoji, title, desc] = emptyMsgs[currentFilter] || emptyMsgs.all;
        container.innerHTML = `<div class="empty-state" style="grid-column:1/-1;">
            <div class="emoji-big">${emoji}</div><h3>${title}</h3><p>${desc}</p></div>`;
        return;
    }

    if (currentView === 'grid') {
        container.innerHTML = notes.map((n, i) => `
            <div class="note-card" style="animation-delay:${i * 0.03}s; --card-color:${n.cover_color || 'var(--accent-gradient)'}" onclick="openEditor(${n.id})" oncontextmenu="showNoteCtx(event, ${n.id}, ${n.is_favorite}, ${n.is_archived}, ${n.is_trashed})">
                <div class="note-card-header">
                    <div class="note-emoji">${n.emoji || '📝'}</div>
                    <div class="note-card-menu" onclick="event.stopPropagation(); showNoteCtx(event, ${n.id}, ${n.is_favorite}, ${n.is_archived}, ${n.is_trashed})">⋯</div>
                </div>
                <div class="note-card-title">${escapeHtml(n.title)}</div>
                <div class="note-card-preview">${escapeHtml(n.preview) || 'Nota vuota...'}</div>
                <div class="note-card-footer">
                    <div class="note-card-date">${n.is_pinned == 1 ? '📌 ' : ''}${timeAgo(n.updated_at)}</div>
                    <div class="note-card-badges">
                        ${n.is_favorite == 1 ? '<span title="Preferito">⭐</span>' : ''}
                        ${n.folder_emoji ? `<span title="${escapeHtml(n.folder_name)}">${n.folder_emoji}</span>` : ''}
                    </div>
                </div>
            </div>`).join('');
    } else {
        container.innerHTML = notes.map(n => `
            <div class="note-list-row" onclick="openEditor(${n.id})" oncontextmenu="showNoteCtx(event, ${n.id}, ${n.is_favorite}, ${n.is_archived}, ${n.is_trashed})">
                <div class="note-emoji">${n.emoji || '📝'}</div>
                <div class="note-list-title">${n.is_pinned == 1 ? '📌 ' : ''}${escapeHtml(n.title)}</div>
                <div class="note-list-preview">${escapeHtml(n.preview)}</div>
                ${n.is_favorite == 1 ? '<span>⭐</span>' : ''}
                <div class="note-list-date">${timeAgo(n.updated_at)}</div>
            </div>`).join('');
    }
}

function escapeHtml(str) {
    if (!str) return '';
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

function timeAgo(dateValue) {
    // Il backend Kotlin restituisce timestamp come numero (epoch millisecondi).
    // Manteniamo comunque la compatibilità con il vecchio formato stringa
    // MySQL ("YYYY-MM-DD HH:MM:SS"), nel caso servisse in futuro.
    const date = typeof dateValue === 'number'
        ? new Date(dateValue)
        : new Date(String(dateValue).replace(' ', 'T'));
    const diff = Math.floor((Date.now() - date.getTime()) / 1000);
    if (diff < 60) return 'adesso';
    if (diff < 3600) return Math.floor(diff / 60) + ' min fa';
    if (diff < 86400) return Math.floor(diff / 3600) + ' ore fa';
    if (diff < 604800) return Math.floor(diff / 86400) + ' giorni fa';
    return date.toLocaleDateString('it-IT');
}

// ---------- CREATE / OPEN NOTE ----------
async function createNewNote() {
    const res = await api('api/notes.php', 'POST', { action: 'create', folder_id: currentFolder || '' });
    if (res.id) window.location.href = 'editor.php?id=' + res.id;
}

async function quickCreateNote(title) {
    if (!title.trim()) return;
    const res = await api('api/notes.php', 'POST', { action: 'create' });
    if (res.id) {
        await api('api/notes.php', 'POST', { action: 'update', id: res.id, title: title, content: '', emoji: '📝' });
        window.location.href = 'editor.php?id=' + res.id;
    }
}

function openEditor(id) {
    window.location.href = 'editor.php?id=' + id;
}

// ---------- CONTEXT MENU NOTE ----------
function showNoteCtx(e, id, isFav, isArc, isTrash) {
    e.preventDefault();
    e.stopPropagation();
    const menu = document.getElementById('ctxMenu');
    let items = '';

    if (isTrash == 1) {
        items = `
            <div class="ctx-item" onclick="ctxAction('restore', ${id})">♻️ Ripristina</div>
            <div class="ctx-sep"></div>
            <div class="ctx-item danger" onclick="ctxAction('delete_permanent', ${id})">🗑️ Elimina definitivamente</div>`;
    } else {
        items = `
            <div class="ctx-item" onclick="ctxAction('toggle', ${id}, 'is_favorite')">${isFav == 1 ? '⭐ Rimuovi dai preferiti' : '⭐ Aggiungi ai preferiti'}</div>
            <div class="ctx-item" onclick="ctxAction('toggle', ${id}, 'is_pinned')">📌 Fissa in alto</div>
            <div class="ctx-item" onclick="ctxAction('duplicate', ${id})">📋 Duplica</div>
            <div class="ctx-sep"></div>
            ${isArc == 1
                ? `<div class="ctx-item" onclick="ctxAction('unarchive', ${id})">📤 Rimuovi da archivio</div>`
                : `<div class="ctx-item" onclick="ctxAction('archive', ${id})">🗄️ Archivia</div>`}
            <div class="ctx-item danger" onclick="ctxAction('trash', ${id})">🗑️ Sposta nel cestino</div>`;
    }

    menu.innerHTML = items;
    menu.style.display = 'block';
    const x = Math.min(e.clientX, window.innerWidth - 220);
    const y = Math.min(e.clientY, window.innerHeight - menu.offsetHeight - 20);
    menu.style.left = x + 'px';
    menu.style.top = y + 'px';
}

async function ctxAction(action, id, field = null) {
    document.getElementById('ctxMenu').style.display = 'none';
    const data = { action, id };
    if (field) data.field = field;
    await api('api/notes.php', 'POST', data);
    const msgs = { toggle: 'Aggiornato', duplicate: 'Nota duplicata', archive: 'Nota archiviata', unarchive: 'Nota ripristinata da archivio', trash: 'Spostata nel cestino', restore: 'Nota ripristinata', delete_permanent: 'Eliminata definitivamente' };
    showToast(msgs[action] || 'Fatto');
    loadNotes(document.getElementById('searchInput')?.value || '');
}

// ---------- FOLDER CONTEXT MENU ----------
function showFolderCtx(e, id, name, emoji, color) {
    e.preventDefault();
    openFolderModal(id, name, emoji, color);
}

// ---------- MODALS ----------
function closeModal(id) { document.getElementById(id).style.display = 'none'; }
function closeAllModals() { document.querySelectorAll('.modal-overlay').forEach(m => m.style.display = 'none'); }

// THEME MODAL
function openThemeModal() {
    const grid = document.getElementById('themeGrid');
    const currentTheme = document.documentElement.getAttribute('data-theme');
    grid.innerHTML = THEMES.map(t => `
        <div class="theme-swatch ${t.id === currentTheme ? 'active' : ''}" onclick="applyTheme('${t.id}', this)">
            <div class="theme-swatch-preview">
                <div style="background:${t.colors[0]}"></div>
                <div style="background:${t.colors[1]}"></div>
                <div style="background:${t.colors[2]}"></div>
            </div>
            <div class="theme-swatch-label">${t.label}</div>
        </div>`).join('');
    document.getElementById('themeModal').style.display = 'flex';
}

async function applyTheme(themeId, el) {
    document.documentElement.setAttribute('data-theme', themeId);
    document.querySelectorAll('.theme-swatch').forEach(s => s.classList.remove('active'));
    el.classList.add('active');
    await api('api/user.php', 'POST', { action: 'set_theme', theme: themeId });
    showToast('Tema applicato', '🎨');
}

// PROFILE MODAL
function openProfileModal() {
    document.getElementById('profileColorGrid').innerHTML = COLORS.map(c =>
        `<div class="color-opt" style="background:${c}" onclick="selectProfileColor('${c}', this)"></div>`).join('');
    document.getElementById('profileModal').style.display = 'flex';
}
let selectedProfileColor = null, selectedProfileEmoji = null;
function selectProfileColor(c, el) {
    selectedProfileColor = c;
    document.querySelectorAll('#profileColorGrid .color-opt').forEach(o => o.classList.remove('active'));
    el.classList.add('active');
}
function toggleProfileEmojiPicker() {
    const grid = document.getElementById('profileEmojiGrid');
    if (grid.style.display === 'none') {
        grid.innerHTML = EMOJIS.map(e => `<div class="emoji-opt" onclick="selectProfileEmoji('${e}')">${e}</div>`).join('');
        grid.style.display = 'grid';
    } else grid.style.display = 'none';
}
function selectProfileEmoji(e) {
    selectedProfileEmoji = e;
    document.getElementById('profileEmojiDisplay').textContent = e;
    document.getElementById('profileEmojiGrid').style.display = 'none';
}
async function saveProfile() {
    const name = document.getElementById('profileName').value.trim();
    if (!name) return showToast('Inserisci un nome', '⚠️');
    const res = await api('api/user.php', 'POST', {
        action: 'update_profile', name,
        emoji: selectedProfileEmoji || document.getElementById('profileEmojiDisplay').textContent,
        color: selectedProfileColor || '#6366f1'
    });
    if (res.success) { showToast('Profilo aggiornato'); setTimeout(() => location.reload(), 800); }
}
async function changePassword() {
    const current_password = document.getElementById('curPass').value;
    const new_password = document.getElementById('newPass').value;
    if (!current_password || !new_password) return showToast('Compila entrambi i campi', '⚠️');
    const res = await api('api/user.php', 'POST', { action: 'change_password', current_password, new_password });
    if (res.error) return showToast(res.error, '⚠️');
    showToast('Password aggiornata! 🔒');
    document.getElementById('curPass').value = ''; document.getElementById('newPass').value = '';
}

// FOLDER MODAL
let folderEditingId = null, folderSelectedEmoji = '📁', folderSelectedColor = '#6366f1';
function openFolderModal(id = null, name = '', emoji = '📁', color = '#6366f1') {
    folderEditingId = id;
    folderSelectedEmoji = emoji;
    folderSelectedColor = color;
    document.getElementById('folderModalTitle').textContent = id ? '📁 Modifica cartella' : '📁 Nuova cartella';
    document.getElementById('folderName').value = name;
    document.getElementById('folderEmojiDisplay').textContent = emoji;
    document.getElementById('folderColorGrid').innerHTML = COLORS.map(c =>
        `<div class="color-opt ${c === color ? 'active' : ''}" style="background:${c}" onclick="selectFolderColor('${c}', this)"></div>`).join('');
    document.getElementById('deleteFolderBtn').style.display = id ? 'flex' : 'none';
    document.getElementById('folderModal').style.display = 'flex';
}
function selectFolderColor(c, el) {
    folderSelectedColor = c;
    document.querySelectorAll('#folderColorGrid .color-opt').forEach(o => o.classList.remove('active'));
    el.classList.add('active');
}
function toggleFolderEmojiPicker() {
    const grid = document.getElementById('folderEmojiGrid');
    if (grid.style.display === 'none') {
        grid.innerHTML = EMOJIS.map(e => `<div class="emoji-opt" onclick="selectFolderEmoji('${e}')">${e}</div>`).join('');
        grid.style.display = 'grid';
    } else grid.style.display = 'none';
}
function selectFolderEmoji(e) {
    folderSelectedEmoji = e;
    document.getElementById('folderEmojiDisplay').textContent = e;
    document.getElementById('folderEmojiGrid').style.display = 'none';
}
async function saveFolder() {
    const name = document.getElementById('folderName').value.trim();
    if (!name) return showToast('Inserisci un nome', '⚠️');
    const action = folderEditingId ? 'update' : 'create';
    const data = { action, name, emoji: folderSelectedEmoji, color: folderSelectedColor };
    if (folderEditingId) data.id = folderEditingId;
    await api('api/folders.php', 'POST', data);
    showToast('Cartella salvata');
    closeModal('folderModal');
    setTimeout(() => location.reload(), 600);
}
async function deleteFolder() {
    if (!folderEditingId) return;
    if (!confirm('Eliminare questa cartella? Le note al suo interno non verranno eliminate.')) return;
    await api('api/folders.php', 'POST', { action: 'delete', id: folderEditingId });
    showToast('Cartella eliminata');
    closeModal('folderModal');
    setTimeout(() => location.reload(), 600);
}
