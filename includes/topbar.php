<header class="h-16 bg-surface-900/80 backdrop-blur-xl border-b border-white/5 flex items-center justify-between px-4 sm:px-6 sticky top-0 z-30">
    <div class="flex items-center gap-4">
        <button onclick="toggleSidebar()" class="lg:hidden p-2 rounded-lg hover:bg-white/5 text-surface-400 hover:text-white transition-colors" aria-label="Menu">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
        </button>
        <h2 class="text-surface-400 text-sm font-medium hidden sm:block"><?= $pageTitle ?? 'Tableau de bord' ?></h2>
    </div>
    <div class="flex items-center gap-3">
        <div class="flex items-center gap-3 px-3 py-1.5 rounded-xl bg-white/5">
            <div class="w-8 h-8 rounded-lg bg-primary-500/20 flex items-center justify-center">
                <span class="text-sm font-bold text-primary-400"><?= strtoupper(substr($currentUser['full_name'] ?? $currentUser['username'], 0, 2)) ?></span>
            </div>
            <div class="hidden sm:block">
                <p class="text-sm font-medium text-white"><?= htmlspecialchars($currentUser['full_name'] ?? $currentUser['username']) ?></p>
                <p class="text-xs text-surface-500 capitalize"><?= $role ?></p>
            </div>
        </div>
    </div>
</header>
