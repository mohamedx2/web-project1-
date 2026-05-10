<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$error_msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? $_POST['email'] ?? '');
    $password = md5($_POST['password']);

    if (!empty($username) && !empty($_POST['password'])) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND password = ? AND status = 'active'");
        $stmt->bind_param("sss", $username, $username, $password);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            header("Location: " . getDashboardUrl());
            exit();
        } else {
            $error_msg = "Identifiants incorrects. Veuillez réessayer.";
        }
    } else {
        $error_msg = "Veuillez remplir tous les champs.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - EduPlatform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/web-project/assets/css/style.css">
    <style>
        * { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        body { background: #0c0a09; }
        .glow-a { position: absolute; top: 20%; left: 5%; width: 600px; height: 600px; background: radial-gradient(circle, rgba(16,185,129,0.12) 0%, transparent 70%); border-radius: 50%; pointer-events: none; }
        .glow-b { position: absolute; bottom: 5%; right: 10%; width: 450px; height: 450px; background: radial-gradient(circle, rgba(245,158,11,0.08) 0%, transparent 70%); border-radius: 50%; pointer-events: none; }
    </style>
</head>
<body class="text-stone-300 min-h-screen flex flex-col selection:bg-emerald-500/30 selection:text-emerald-200">

<nav class="glass sticky top-0 z-50 border-b border-white/5">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="bg-emerald-500/20 p-2 rounded-xl border border-emerald-500/20">
                    <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342"/></svg>
                </div>
                <span class="text-white font-bold text-xl tracking-tight">EduPlatform</span>
            </div>
            <a href="register.php" class="text-stone-400 hover:text-white transition-colors text-sm font-medium">Créer un compte</a>
        </div>
    </div>
</nav>

<main class="flex-grow flex items-center justify-center p-4 relative overflow-hidden">
    <div class="glow-a"></div>
    <div class="glow-b"></div>

    <div class="glass-strong shadow-2xl rounded-3xl p-8 w-full max-w-md rise relative z-10">

        <?php if ($error_msg): ?>
        <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20 flex items-start gap-3" role="alert">
            <svg class="w-5 h-5 text-red-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
            <p class="text-sm font-medium text-red-300"><?= htmlspecialchars($error_msg) ?></p>
        </div>
        <?php endif; ?>

        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-emerald-500/10 text-emerald-400 mb-5 border border-emerald-500/20 shadow-lg shadow-emerald-500/5">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
            </div>
            <h1 class="text-3xl font-extrabold text-white tracking-tight">Connexion - EduPlatform</h1>
            <p class="text-stone-500 mt-2 text-sm">Connectez-vous pour accéder à votre espace</p>
        </div>

        <form method="POST" class="space-y-5" id="loginForm" novalidate>
            <input type="hidden" name="login" value="1">
            <div>
                <label for="username" class="block text-sm font-semibold text-stone-300 mb-1.5">Nom d'utilisateur ou e-mail</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-stone-500 group-focus-within:text-emerald-400 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                    </div>
                    <input type="text" id="username" name="username" autocomplete="username" required
                        class="w-full pl-11 pr-4 py-3 bg-stone-900/60 border border-stone-700/50 rounded-xl focus:bg-stone-900 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all text-white placeholder:text-stone-600 min-h-[44px]"
                        placeholder="admin@eduplatform.com">
                </div>
            </div>
            <div>
                <label for="password" class="block text-sm font-semibold text-stone-300 mb-1.5">Mot de passe</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-stone-500 group-focus-within:text-emerald-400 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 0 1 21.75 8.25Z"/></svg>
                    </div>
                    <input type="password" id="password" name="password" autocomplete="current-password" required
                        class="w-full pl-11 pr-11 py-3 bg-stone-900/60 border border-stone-700/50 rounded-xl focus:bg-stone-900 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition-all text-white placeholder:text-stone-600 min-h-[44px]"
                        placeholder="••••••••">
                    <button type="button" onclick="togglePassword('password')" class="absolute right-3 top-1/2 -translate-y-1/2 p-1 text-stone-500 hover:text-stone-300 transition-colors" aria-label="Afficher le mot de passe">
                        <svg id="eyeIcon-password" class="w-5 h-5 eye-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                    </button>
                </div>
            </div>
            <div class="pt-2">
                <button type="submit" id="loginBtn"
                    class="w-full bg-emerald-500 hover:bg-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2 focus:ring-offset-[#0c0a09] text-stone-950 font-bold py-3 rounded-xl shadow-lg shadow-emerald-500/25 transition-all min-h-[44px] flex items-center justify-center">
                    <span id="btnText">Se connecter</span>
                    <svg id="btnArrow" class="w-5 h-5 ml-2 -mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    <svg id="btnSpinner" class="hidden w-5 h-5 ml-2 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 3v3m0 12v3m9-9h-3M6 12H3m15.364-6.364-2.121 2.121M7.757 16.243l-2.121 2.121m0-12.728 2.121 2.121M16.243 16.243l2.121 2.121"/></svg>
                </button>
            </div>
        </form>
        <p class="mt-6 text-center text-stone-400 text-sm">
            Pas encore de compte ?
            <a href="register.php" class="text-emerald-400 hover:text-emerald-300 transition-colors font-medium">S'inscrire</a>
        </p>
    </div>
</main>

<footer class="border-t border-white/5 relative z-10">
    <div class="max-w-7xl mx-auto px-4 py-6 text-center text-sm text-stone-600 font-medium">
        <p>&copy; 2026 EduPlatform</p>
    </div>
</footer>

<script src="/web-project/assets/js/app.js"></script>
<script>
document.getElementById('loginForm')?.addEventListener('submit', function() {
    const btn = document.getElementById('loginBtn');
    const text = document.getElementById('btnText');
    const arrow = document.getElementById('btnArrow');
    const spin = document.getElementById('btnSpinner');
    if (btn) {
        btn.disabled = true;
        btn.classList.add('opacity-80', 'cursor-wait');
        if (text) text.textContent = 'Connexion...';
        if (arrow) arrow.classList.add('hidden');
        if (spin) spin.classList.remove('hidden');
    }
});
</script>
</body>
</html>
