<?php
require_once __DIR__ . '/../includes/functions.php';
if (!isLoggedIn()) jsonResponse(['error' => 'Non autorizzato'], 401);

$userId = $_SESSION['user_id'];
$db = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'set_theme':
        $theme = $_POST['theme'] ?? 'aurora-light';
        $allowed = ['aurora-light','aurora-dark','forest-light','forest-dark','sunset-light','sunset-dark','ocean-light','ocean-dark','midnight-dark','rose-light'];
        if (!in_array($theme, $allowed)) jsonResponse(['error' => 'Tema non valido'], 400);
        $stmt = $db->prepare("UPDATE users SET theme = ? WHERE id = ?");
        $stmt->execute([$theme, $userId]);
        jsonResponse(['success' => true]);
        break;

    case 'update_profile':
        $name = trim($_POST['name'] ?? '');
        $emoji = $_POST['emoji'] ?? '😀';
        $color = $_POST['color'] ?? '#6366f1';
        if (!$name) jsonResponse(['error' => 'Nome richiesto'], 400);
        $stmt = $db->prepare("UPDATE users SET name=?, avatar_emoji=?, avatar_color=? WHERE id=?");
        $stmt->execute([$name, $emoji, $color, $userId]);
        jsonResponse(['success' => true]);
        break;

    case 'change_password':
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $u = $stmt->fetch();
        if (!password_verify($current, $u['password'])) jsonResponse(['error' => 'Password attuale errata'], 400);
        if (strlen($new) < 6) jsonResponse(['error' => 'La nuova password deve avere almeno 6 caratteri'], 400);
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $upd = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $upd->execute([$hash, $userId]);
        jsonResponse(['success' => true]);
        break;

    default:
        jsonResponse(['error' => 'Azione non valida'], 400);
}
