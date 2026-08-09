<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$userId = $_SESSION['user_id'];
$db = getDB();

// Cartelle dell'utente, per organizzare le note esportate nelle stesse sottocartelle
$folders = $db->prepare("SELECT id, name FROM folders WHERE user_id = ?");
$folders->execute([$userId]);
$folderNames = [];
foreach ($folders->fetchAll() as $f) {
    $folderNames[$f['id']] = $f['name'];
}

// Note attive e archiviate (il cestino è escluso di proposito)
$notes = $db->prepare("
    SELECT * FROM notes WHERE user_id = ? AND is_trashed = 0
    ORDER BY folder_id, title
");
$notes->execute([$userId]);
$allNotes = $notes->fetchAll();

$zipPath = tempnam(sys_get_temp_dir(), 'noteflow_backup_');
$zip = new ZipArchive();
$zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

$usedNames = [];

function sanitizeFileName($name) {
    $clean = preg_replace('/[\/\\\\:*?"<>|]/u', '_', trim($name));
    return $clean === '' ? 'Senza_titolo' : mb_substr($clean, 0, 100);
}

foreach ($allNotes as $note) {
    $folderPath = '';
    if (!empty($note['folder_id']) && isset($folderNames[$note['folder_id']])) {
        $folderPath = sanitizeFileName($folderNames[$note['folder_id']]) . '/';
    }

    $baseName = sanitizeFileName($note['title'] ?: 'Senza titolo');
    $finalName = $baseName;
    $counter = 2;
    while (isset($usedNames[$folderPath . $finalName])) {
        $finalName = $baseName . " ($counter)";
        $counter++;
    }
    $usedNames[$folderPath . $finalName] = true;

    $plain = trim(html_entity_decode(strip_tags(
        preg_replace('/<br\s*\/?>/i', "\n", preg_replace('/<\/p>/i', "\n\n", $note['content']))
    ), ENT_QUOTES, 'UTF-8'));

    $content = ($note['title'] ?: 'Senza titolo') . "\n";
    $content .= str_repeat('=', 40) . "\n";
    $content .= "Creata: " . date('d/m/Y H:i', strtotime($note['created_at'])) . "\n";
    $content .= "Modificata: " . date('d/m/Y H:i', strtotime($note['updated_at'])) . "\n\n";
    $content .= $plain;

    // addFromString scrive in UTF-8 senza alterazioni: caratteri cinesi,
    // giapponesi, coreani o qualunque altro Unicode restano intatti.
    $zip->addFromString($folderPath . $finalName . '.txt', $content);
}

$zip->close();

$downloadName = 'NoteFlow_backup_' . date('Y-m-d_Hi') . '.zip';
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($zipPath));
readfile($zipPath);
unlink($zipPath);
