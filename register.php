<?php
require_once __DIR__ . '/includes/functions.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$name || !$email || !$password) {
        $error = 'Compila tutti i campi.';
    } elseif (strlen($password) < 6) {
        $error = 'La password deve avere almeno 6 caratteri.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email non valida.';
    } else {
        $stmt = getDB()->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Questa email è già registrata.';
        } else {
            $colors = ['#6366f1','#16a34a','#f97316','#0ea5e9','#e11d74','#8b5cf6'];
            $emojis = ['😀','🚀','🎨','🌟','🦊','🌈','🔥','💡'];
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = getDB()->prepare("INSERT INTO users (name, email, password, avatar_color, avatar_emoji) VALUES (?,?,?,?,?)");
            $ins->execute([$name, $email, $hash, $colors[array_rand($colors)], $emojis[array_rand($emojis)]]);
            $_SESSION['user_id'] = getDB()->lastInsertId();
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it" data-theme="aurora-light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registrati · NoteFlow</title>
<link rel="stylesheet" href="assets/css/themes.css?v=2">
<link rel="stylesheet" href="assets/css/app.css?v=2">
</head>
<body>
<div class="blob-field">
    <div class="blob blob1"></div>
    <div class="blob blob2"></div>
    <div class="blob blob3"></div>
</div>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="logo-icon">✨</div>
            <h1>NoteFlow</h1>
        </div>
        <p class="auth-subtitle">Crea il tuo account e inizia a scrivere.</p>

        <?php if ($error): ?>
        <div class="auth-error">⚠️ <?= sanitize($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Nome</label>
                <input type="text" name="name" class="form-input" placeholder="Il tuo nome" required autofocus value="<?= sanitize($_POST['name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-input" placeholder="tu@esempio.com" required value="<?= sanitize($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-input" placeholder="Minimo 6 caratteri" required>
            </div>
            <button type="submit" class="btn-primary">
                Crea account
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
            </button>
        </form>

        <div class="auth-footer">
            Hai già un account? <a href="login.php">Accedi</a>
        </div>
    </div>
</div>
</body>
</html>
