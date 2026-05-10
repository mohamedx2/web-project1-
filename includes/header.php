<?php
$currentUser = getCurrentUser();
$role = $_SESSION['user_role'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'EduPlatform' ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { 50: '#ecfdf5', 100: '#d1fae5', 200: '#a7f3d0', 300: '#6ee7b7', 400: '#34d399', 500: '#10b981', 600: '#059669', 700: '#047857', 800: '#065f46', 900: '#064e3b' },
                        surface: { 50: '#fafaf9', 100: '#f5f5f4', 200: '#e7e5e4', 300: '#d6d3d1', 400: '#a8a29e', 500: '#78716c', 600: '#57534e', 700: '#44403c', 800: '#292524', 900: '#1c1917', 950: '#0c0a09' }
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/web-project/assets/css/style.css">
</head>
<body class="bg-surface-950 text-surface-300 font-[Inter] antialiased selection:bg-primary-500/30 selection:text-primary-200">
<div class="min-h-screen flex">
<?php if ($currentUser): ?>
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="flex-1 flex flex-col min-h-screen lg:ml-64">
        <?php include __DIR__ . '/topbar.php'; ?>
        <main class="flex-1 p-4 sm:p-6 lg:p-8">
<?php endif; ?>
