<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header("Location: " . getDashboardUrl());
    exit();
}

$total_users = 0;
$total_students = 0;
$total_teachers = 0;
$total_courses = 0;
$total_classes = 0;

$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result) $total_users = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
if ($result) $total_students = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'");
if ($result) $total_teachers = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM courses");
if ($result) $total_courses = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM classes");
if ($result) $total_classes = $result->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - La plateforme éducative nouvelle génération</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/web-project/assets/css/style.css">
    <style>
        * { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        body { background: #0c0a09; }
        .hero-gradient { background: radial-gradient(ellipse at top center, rgba(16,185,129,0.08) 0%, transparent 60%), radial-gradient(ellipse at bottom left, rgba(245,158,11,0.05) 0%, transparent 50%); }
        .glow-hero { position: absolute; top: -20%; left: 50%; transform: translateX(-50%); width: 800px; height: 800px; background: radial-gradient(circle, rgba(16,185,129,0.1) 0%, transparent 70%); border-radius: 50%; pointer-events: none; }
        .stagger-1 { animation-delay: 0.1s; }
        .stagger-2 { animation-delay: 0.2s; }
        .stagger-3 { animation-delay: 0.3s; }
        .stagger-4 { animation-delay: 0.4s; }
        .stagger-5 { animation-delay: 0.5s; }
        .gradient-text { background: linear-gradient(135deg, #34d399, #10b981, #059669); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        @media (prefers-reduced-motion: reduce) {
            .rise, .slideUp { animation: none; opacity: 1; transform: none; }
        }
    </style>
</head>
<body class="text-stone-300 min-h-screen flex flex-col selection:bg-emerald-500/30 selection:text-emerald-200">

<!-- Navigation -->
<nav class="glass sticky top-0 z-50 border-b border-white/5">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="bg-emerald-500/20 p-2 rounded-xl border border-emerald-500/20">
                    <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342"/></svg>
                </div>
                <span class="text-white font-bold text-xl tracking-tight">EduPlatform</span>
            </div>
            <div class="flex items-center gap-4">
                <a href="login.php" class="text-stone-400 hover:text-white transition-colors text-sm font-medium">Connexion</a>
                <a href="register.php" class="bg-emerald-500 hover:bg-emerald-400 text-stone-950 font-bold text-sm px-4 py-2 rounded-xl transition-all shadow-lg shadow-emerald-500/25">S'inscrire</a>
            </div>
        </div>
    </div>
</nav>

<!-- Hero -->
<section class="relative overflow-hidden hero-gradient">
    <div class="glow-hero"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24 sm:py-32 relative z-10">
        <div class="text-center max-w-3xl mx-auto">
            <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm font-medium mb-8 rise">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z"/></svg>
                Plateforme tout-en-un
            </div>
            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-white tracking-tight leading-tight rise stagger-1">
                La plateforme éducative<br>
                <span class="gradient-text">nouvelle génération</span>
            </h1>
            <p class="mt-6 text-lg sm:text-xl text-stone-400 max-w-2xl mx-auto leading-relaxed rise stagger-2">
                Gérez vos cours, suivez les notes et l'assiduité de vos étudiants. Une solution complète pour les établissements d'enseignement moderne.
            </p>
            <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-4 rise stagger-3">
                <a href="register.php" class="bg-emerald-500 hover:bg-emerald-400 text-stone-950 font-bold px-8 py-3.5 rounded-xl text-lg transition-all shadow-lg shadow-emerald-500/25 min-h-[44px] flex items-center">
                    Commencer maintenant
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                </a>
                <a href="#features" class="glass-strong hover:bg-white/[0.08] text-stone-300 font-semibold px-8 py-3.5 rounded-xl text-lg transition-all min-h-[44px] flex items-center">
                    En savoir plus
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Stats -->
<section class="border-t border-white/5">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">
            <div class="glass-card rounded-2xl p-6 text-center rise stagger-1">
                <p class="text-3xl sm:text-4xl font-black text-white"><?= $total_users ?></p>
                <p class="text-sm text-stone-400 font-medium mt-1">Utilisateurs</p>
            </div>
            <div class="glass-card rounded-2xl p-6 text-center rise stagger-2">
                <p class="text-3xl sm:text-4xl font-black text-white"><?= $total_students ?></p>
                <p class="text-sm text-stone-400 font-medium mt-1">Étudiants</p>
            </div>
            <div class="glass-card rounded-2xl p-6 text-center rise stagger-3">
                <p class="text-3xl sm:text-4xl font-black text-white"><?= $total_courses ?></p>
                <p class="text-sm text-stone-400 font-medium mt-1">Cours</p>
            </div>
            <div class="glass-card rounded-2xl p-6 text-center rise stagger-4">
                <p class="text-3xl sm:text-4xl font-black text-white"><?= $total_classes ?></p>
                <p class="text-sm text-stone-400 font-medium mt-1">Classes</p>
            </div>
        </div>
    </div>
</section>

<!-- Features -->
<section id="features" class="border-t border-white/5">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
        <div class="text-center mb-16">
            <h2 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight">Tout ce dont vous avez besoin</h2>
            <p class="mt-4 text-stone-400 text-lg max-w-xl mx-auto">Des outils puissants pour gérer votre établissement efficacement.</p>
        </div>
        <div class="grid md:grid-cols-3 gap-6">
            <div class="glass-card rounded-2xl p-8 hover:border-emerald-500/20 transition-all duration-300 rise stagger-1 group">
                <div class="w-14 h-14 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center mb-6 group-hover:bg-emerald-500/20 transition-all">
                    <svg class="w-7 h-7 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                </div>
                <h3 class="text-xl font-bold text-white mb-3">Gestion des cours</h3>
                <p class="text-stone-400 leading-relaxed">Créez et organisez vos cours par classe et matière. Assignez des enseignants et gérez les programmes scolaires.</p>
            </div>
            <div class="glass-card rounded-2xl p-8 hover:border-emerald-500/20 transition-all duration-300 rise stagger-2 group">
                <div class="w-14 h-14 rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center mb-6 group-hover:bg-amber-500/20 transition-all">
                    <svg class="w-7 h-7 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
                </div>
                <h3 class="text-xl font-bold text-white mb-3">Suivi des notes</h3>
                <p class="text-stone-400 leading-relaxed">Enregistrez et visualisez les notes des étudiants. Calculez automatiquement les moyennes et générez des rapports.</p>
            </div>
            <div class="glass-card rounded-2xl p-8 hover:border-emerald-500/20 transition-all duration-300 rise stagger-3 group">
                <div class="w-14 h-14 rounded-2xl bg-blue-500/10 border border-blue-500/20 flex items-center justify-center mb-6 group-hover:bg-blue-500/20 transition-all">
                    <svg class="w-7 h-7 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm0 2.25h.008v.008H12v-.008ZM9.75 15h.008v.008H9.75V15Zm0 2.25h.008v.008H9.75v-.008ZM7.5 15h.008v.008H7.5V15Zm0 2.25h.008v.008H7.5v-.008Zm6.75-4.5h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V15Zm0 2.25h.008v.008h-.008v-.008Zm2.25-4.5h.008v.008H16.5v-.008Zm0 2.25h.008v.008H16.5V15Z"/></svg>
                </div>
                <h3 class="text-xl font-bold text-white mb-3">Présences & Assiduité</h3>
                <p class="text-stone-400 leading-relaxed">Suivez l'assiduité en temps réel. Gérez les absences, retards et justificatifs simplement.</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="border-t border-white/5">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
        <div class="glass-strong rounded-3xl p-8 sm:p-12 text-center relative overflow-hidden">
            <div class="relative z-10">
                <h2 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight">Prêt à démarrer ?</h2>
                <p class="mt-4 text-stone-400 text-lg max-w-lg mx-auto">Rejoignez les établissements qui nous font confiance pour leur gestion éducative.</p>
                <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="register.php" class="bg-emerald-500 hover:bg-emerald-400 text-stone-950 font-bold px-8 py-3.5 rounded-xl text-lg transition-all shadow-lg shadow-emerald-500/25 min-h-[44px]">Créer un compte gratuit</a>
                    <a href="login.php" class="glass-card hover:bg-white/[0.06] text-stone-300 font-semibold px-8 py-3.5 rounded-xl text-lg transition-all min-h-[44px]">Se connecter</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="border-t border-white/5">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="bg-emerald-500/20 p-1.5 rounded-lg border border-emerald-500/20">
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342"/></svg>
                </div>
                <span class="text-white font-bold">EduPlatform</span>
            </div>
            <p class="text-stone-600 text-sm font-medium">&copy; 2026 EduPlatform. Tous droits réservés.</p>
        </div>
    </div>
</footer>

<script src="/web-project/assets/js/app.js"></script>
</body>
</html>
