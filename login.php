<?php
require_once __DIR__ . '/includes/functions.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($email && $password) {
        $stmt = getDB()->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $upd = getDB()->prepare("UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
            $upd->execute([$user['id']]);
            header('Location: index.php');
            exit;
        } else {
            $error = 'Email o password non corretti.';
        }
    } else {
        $error = 'Compila tutti i campi.';
    }
}
?>
<!DOCTYPE html>
<html lang="it" data-theme="aurora-light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Accedi · NoteFlow</title>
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
            <div class="logo-icon">📝</div>
            <h1>NoteFlow</h1>
        </div>
        <p class="auth-subtitle">Le tue idee, organizzate e belle da vedere.</p>

        <?php if ($error): ?>
        <div class="auth-error">⚠️ <?= sanitize($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-input" placeholder="tu@esempio.com" required autofocus value="<?= sanitize($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-input" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn-primary">
                Accedi
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
            </button>
        </form>

        <div class="demo-hint">✨ Demo: <strong>demo@noteflow.app</strong> / <strong>demo1234</strong></div>

        <div class="auth-footer">
            Non hai un account? <a href="register.php">Registrati gratis</a>
        </div>
    </div>
</div>
</body>
</html>
