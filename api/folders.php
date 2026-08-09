<?php
require_once __DIR__ . '/../includes/functions.php';
if (!isLoggedIn()) jsonResponse(['error' => 'Non autorizzato'], 401);

$userId = $_SESSION['user_id'];
$db = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'list':
        $stmt = $db->prepare("SELECT f.*, (SELECT COUNT(*) FROM notes n WHERE n.folder_id = f.id AND n.is_trashed=0) as note_count
                               FROM folders f WHERE f.user_id = ? ORDER BY f.position, f.name");
        $stmt->execute([$userId]);
        jsonResponse(['folders' => $stmt->fetchAll()]);
        break;

    case 'create':
        $name = trim($_POST['name'] ?? 'Nuova cartella') ?: 'Nuova cartella';
        $emoji = $_POST['emoji'] ?? '📁';
        $color = $_POST['color'] ?? '#6366f1';
        $stmt = $db->prepare("INSERT INTO folders (user_id, name, emoji, color) VALUES (?,?,?,?)");
        $stmt->execute([$userId, $name, $emoji, $color]);
        jsonResponse(['id' => $db->lastInsertId(), 'name' => $name, 'emoji' => $emoji, 'color' => $color]);
        break;

    case 'update':
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $emoji = $_POST['emoji'] ?? '📁';
        $color = $_POST['color'] ?? '#6366f1';
        $stmt = $db->prepare("UPDATE folders SET name=?, emoji=?, color=? WHERE id=? AND user_id=?");
        $stmt->execute([$name, $emoji, $color, $id, $userId]);
        jsonResponse(['success' => true]);
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM folders WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        jsonResponse(['success' => true]);
        break;

    default:
        jsonResponse(['error' => 'Azione non valida'], 400);
}
