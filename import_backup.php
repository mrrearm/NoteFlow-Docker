<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

if (!isset($_FILES['backup']) || $_FILES['backup']['error'] !== UPLOAD_ERR_OK) {
    jsonResponse(['error' => 'Nessun file valido ricevuto']);
}

$userId = $_SESSION['user_id'];
$db = getDB();

$zip = new ZipArchive();
if ($zip->open($_FILES['backup']['tmp_name']) !== true) {
    jsonResponse(['error' => 'Impossibile aprire l\'archivio ZIP']);
}

$folderCache = []; // nome cartella -> id
$notesImported = 0;
$notesOverwritten = 0;
$errors = [];

function findOrCreateFolder($db, $userId, $name, &$cache) {
    if (isset($cache[$name])) return $cache[$name];

    $stmt = $db->prepare("SELECT id FROM folders WHERE user_id = ? AND name = ? LIMIT 1");
    $stmt->execute([$userId, $name]);
    $existing = $stmt->fetch();

    if ($existing) {
        $id = $existing['id'];
    } else {
        $ins = $db->prepare("INSERT INTO folders (user_id, name, emoji) VALUES (?, ?, '📁')");
        $ins->execute([$userId, $name]);
        $id = $db->lastInsertId();
    }
    $cache[$name] = $id;
    return $id;
}

for ($i = 0; $i < $zip->numFiles; $i++) {
    $entryName = $zip->getNameIndex($i);
    if (substr($entryName, -1) === '/' || strtolower(substr($entryName, -4)) !== '.txt') continue;

    try {
        // UTF-8 esplicito: preserva correttamente cinese/giapponese/coreano/emoji
        $text = $zip->getFromIndex($i);

        $folderId = null;
        $lastSlash = strrpos($entryName, '/');
        if ($lastSlash !== false && $lastSlash > 0) {
            $folderName = substr($entryName, 0, $lastSlash);
            $folderId = findOrCreateFolder($db, $userId, $folderName, $folderCache);
        }

        $lines = explode("\n", $text);
        $fileBaseName = basename($entryName, '.txt');
        $title = $fileBaseName;
        $bodyStart = 0;

        if (count($lines) > 1 && strpos($lines[1], '=') === 0) {
            $title = trim($lines[0]) !== '' ? trim($lines[0]) : $fileBaseName;
            $j = 2;
            while ($j < count($lines) && trim($lines[$j]) !== '') $j++;
            $bodyStart = min($j + 1, count($lines));
        }

        $body = trim(implode("\n", array_slice($lines, $bodyStart)));
        $paragraphs = array_filter(explode("\n\n", $body), fn($p) => trim($p) !== '');
        $htmlContent = '';
        foreach ($paragraphs as $p) {
            $htmlContent .= '<p>' . nl2br(htmlspecialchars($p, ENT_QUOTES, 'UTF-8')) . '</p>';
        }
        if ($htmlContent === '') $htmlContent = '<p></p>';

        $wordCount = trim($body) === '' ? 0 : count(preg_split('/\s+/u', trim($body)));

        // Riusa (sovrascrive) una nota esistente con lo stesso titolo nella
        // stessa cartella, invece di duplicarla ad ogni reimportazione.
        $findStmt = $db->prepare("SELECT id FROM notes WHERE user_id = ? AND title = ? AND folder_id IS ? AND is_trashed = 0 LIMIT 1");
        $findStmt->execute([$userId, $title, $folderId]);
        $existingNote = $findStmt->fetch();

        if ($existingNote) {
            $upd = $db->prepare("UPDATE notes SET content = ?, content_plain = ?, word_count = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $upd->execute([$htmlContent, $body, $wordCount, $existingNote['id']]);
            $notesOverwritten++;
        } else {
            $ins = $db->prepare("
                INSERT INTO notes (user_id, folder_id, title, emoji, content, content_plain, word_count)
                VALUES (?, ?, ?, '📝', ?, ?, ?)
            ");
            $ins->execute([$userId, $folderId, $title, $htmlContent, $body, $wordCount]);
            $notesImported++;
        }
    } catch (Exception $e) {
        $errors[] = "$entryName: " . $e->getMessage();
    }
}

$zip->close();

jsonResponse([
    'notes_imported' => $notesImported,
    'notes_overwritten' => $notesOverwritten,
    'folders_touched' => count($folderCache),
    'errors' => $errors,
]);
