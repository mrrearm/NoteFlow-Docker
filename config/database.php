<?php
// ============================================
// CONFIGURAZIONE DATABASE
// ============================================
// Versione SQLite per l'app Android standalone: nessun server
// MySQL esterno necessario. Il file .sqlite viene creato in
// automatico al primo avvio (vedi database_sqlite.sql) nella
// cartella dati privata dell'app, passata da Kotlin tramite la
// variabile d'ambiente NOTEFLOW_DB_PATH.
define('DB_PATH', getenv('NOTEFLOW_DB_PATH') ?: __DIR__ . '/../data/noteflow.sqlite');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $isNew = !file_exists(DB_PATH);
            $dataDir = dirname(DB_PATH);
            if (!is_dir($dataDir)) {
                mkdir($dataDir, 0777, true);
            }
            $pdo = new PDO('sqlite:' . DB_PATH);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA foreign_keys = ON');

            if ($isNew) {
                $schema = file_get_contents(__DIR__ . '/../database_sqlite.sql');
                $pdo->exec($schema);
            }
        } catch (PDOException $e) {
            die("Errore di connessione al database: " . $e->getMessage());
        }
    }
    return $pdo;
}
