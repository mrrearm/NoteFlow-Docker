<?php
require_once __DIR__ . '/../includes/functions.php';
if (!isLoggedIn()) jsonResponse(['error' => 'Non autorizzato'], 401);

$userId = $_SESSION['user_id'];
$db = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    case 'list':
        $filter = $_GET['filter'] ?? 'all'; // all, favorites, archived, trashed
        $folderId = $_GET['folder_id'] ?? null;
        $search = trim($_GET['search'] ?? '');

        $sql = "SELECT n.*, f.name as folder_name, f.emoji as folder_emoji,
                GROUP_CONCAT(t.name, ',') as tag_names,
                GROUP_CONCAT(t.color, ',') as tag_colors
                FROM notes n
                LEFT JOIN folders f ON n.folder_id = f.id
                LEFT JOIN note_tags nt ON n.id = nt.note_id
                LEFT JOIN tags t ON nt.tag_id = t.id
                WHERE n.user_id = ?";
        $params = [$userId];

        if ($search !== '') {
            $sql .= " AND (n.title LIKE ? OR n.content_plain LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        if ($filter === 'favorites') {
            $sql .= " AND n.is_favorite = 1 AND n.is_trashed = 0";
        } elseif ($filter === 'archived') {
            $sql .= " AND n.is_archived = 1 AND n.is_trashed = 0";
        } elseif ($filter === 'trashed') {
            $sql .= " AND n.is_trashed = 1";
        } else {
            $sql .= " AND n.is_trashed = 0 AND n.is_archived = 0";
        }

        if ($folderId) {
            $sql .= " AND n.folder_id = ?";
            $params[] = $folderId;
        }

        $sql .= " GROUP BY n.id ORDER BY n.is_pinned DESC, n.updated_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $notes = $stmt->fetchAll();

        foreach ($notes as &$n) {
            $n['preview'] = mb_substr(strip_tags($n['content_plain'] ?? ''), 0, 160);
        }

        jsonResponse(['notes' => $notes]);
        break;

    case 'get':
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM notes WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        $note = $stmt->fetch();
        if (!$note) jsonResponse(['error' => 'Nota non trovata'], 404);

        $tagStmt = $db->prepare("SELECT t.* FROM tags t JOIN note_tags nt ON t.id = nt.tag_id WHERE nt.note_id = ?");
        $tagStmt->execute([$id]);
        $note['tags'] = $tagStmt->fetchAll();

        jsonResponse(['note' => $note]);
        break;

    case 'create':
        $stmt = $db->prepare("INSERT INTO notes (user_id, title, emoji, content, folder_id) VALUES (?, 'Senza titolo', '📝', '', ?)");
        $folderId = !empty($_POST['folder_id']) ? (int)$_POST['folder_id'] : null;
        $stmt->execute([$userId, $folderId]);
        $newId = $db->lastInsertId();
        jsonResponse(['id' => $newId]);
        break;

    case 'update':
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? 'Senza titolo') ?: 'Senza titolo';
        $content = $_POST['content'] ?? '';
        $emoji = $_POST['emoji'] ?? '📝';
        $contentPlain = trim(strip_tags($content));
        $wordCount = str_word_count($contentPlain);

        $check = $db->prepare("SELECT id FROM notes WHERE id = ? AND user_id = ?");
        $check->execute([$id, $userId]);
        if (!$check->fetch()) jsonResponse(['error' => 'Nota non trovata'], 404);

        $stmt = $db->prepare("UPDATE notes SET title=?, content=?, content_plain=?, emoji=?, word_count=? WHERE id=? AND user_id=?");
        $stmt->execute([$title, $content, $contentPlain, $emoji, $wordCount, $id, $userId]);

        jsonResponse(['success' => true, 'word_count' => $wordCount]);
        break;

    case 'update_meta':
        // aggiorna singole proprietà: colore copertina, cartella, colore tag ecc
        $id = (int)($_POST['id'] ?? 0);
        $field = $_POST['field'] ?? '';
        $value = $_POST['value'] ?? null;
        $allowed = ['folder_id', 'cover_color', 'color_tag', 'emoji'];
        if (!in_array($field, $allowed)) jsonResponse(['error' => 'Campo non valido'], 400);

        $stmt = $db->prepare("UPDATE notes SET $field = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$value === '' ? null : $value, $id, $userId]);
        jsonResponse(['success' => true]);
        break;

    case 'toggle':
        $id = (int)($_POST['id'] ?? 0);
        $field = $_POST['field'] ?? ''; // is_favorite, is_pinned
        if (!in_array($field, ['is_favorite', 'is_pinned'])) jsonResponse(['error' => 'Campo non valido'], 400);
        $stmt = $db->prepare("UPDATE notes SET $field = NOT $field WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        jsonResponse(['success' => true]);
        break;

    case 'archive':
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare("UPDATE notes SET is_archived = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        jsonResponse(['success' => true]);
        break;

    case 'unarchive':
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare("UPDATE notes SET is_archived = 0 WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        jsonResponse(['success' => true]);
        break;

    case 'trash':
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare("UPDATE notes SET is_trashed = 1, trashed_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        jsonResponse(['success' => true]);
        break;

    case 'restore':
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare("UPDATE notes SET is_trashed = 0, trashed_at = NULL WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        jsonResponse(['success' => true]);
        break;

    case 'delete_permanent':
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM notes WHERE id = ? AND user_id = ? AND is_trashed = 1");
        $stmt->execute([$id, $userId]);
        jsonResponse(['success' => true]);
        break;

    case 'empty_trash':
        $stmt = $db->prepare("DELETE FROM notes WHERE user_id = ? AND is_trashed = 1");
        $stmt->execute([$userId]);
        jsonResponse(['success' => true]);
        break;

    case 'duplicate':
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM notes WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        $note = $stmt->fetch();
        if (!$note) jsonResponse(['error' => 'Nota non trovata'], 404);
        $ins = $db->prepare("INSERT INTO notes (user_id, folder_id, title, emoji, content, content_plain, word_count) VALUES (?,?,?,?,?,?,?)");
        $ins->execute([$userId, $note['folder_id'], $note['title'] . ' (copia)', $note['emoji'], $note['content'], $note['content_plain'], $note['word_count']]);
        jsonResponse(['id' => $db->lastInsertId()]);
        break;

    case 'stats':
        $stmt = $db->prepare("SELECT
            SUM(CASE WHEN is_trashed=0 AND is_archived=0 THEN 1 ELSE 0 END) as total,
            SUM(CASE WHEN is_favorite=1 AND is_trashed=0 THEN 1 ELSE 0 END) as favorites,
            SUM(CASE WHEN is_archived=1 AND is_trashed=0 THEN 1 ELSE 0 END) as archived,
            SUM(CASE WHEN is_trashed=1 THEN 1 ELSE 0 END) as trashed,
            SUM(CASE WHEN is_trashed=0 THEN word_count ELSE 0 END) as total_words
            FROM notes WHERE user_id = ?");
        $stmt->execute([$userId]);
        jsonResponse(['stats' => $stmt->fetch()]);
        break;

    default:
        jsonResponse(['error' => 'Azione non valida'], 400);
}
