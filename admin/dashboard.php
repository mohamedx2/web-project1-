<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';

$totalUsers = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$totalCourses = $conn->query("SELECT COUNT(*) FROM courses")->fetch_row()[0];
$totalClasses = $conn->query("SELECT COUNT(*) FROM classes")->fetch_row()[0];
$totalEnrollments = $conn->query("SELECT COUNT(*) FROM enrollments")->fetch_row()[0];

$recentUsers = $conn->query("SELECT id, username, full_name, email, role, status, created_at FROM users ORDER BY created_at DESC LIMIT 5");
?>
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-white">Dashboard</h1>
        <p class="text-sm text-surface-500">Overview of your platform</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="p-2.5 rounded-xl bg-primary-500/10 border border-primary-500/20">
                    <svg class="w-5 h-5 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                </div>
                <span class="text-xs font-medium text-surface-500 bg-white/5 px-2.5 py-1 rounded-lg">Total</span>
            </div>
            <p class="text-3xl font-bold text-white"><?= $totalUsers ?></p>
            <p class="text-sm text-surface-400 mt-1">Users</p>
        </div>

        <div class="bg-surface-900 rounded-2xl border border-white/5 p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="p-2.5 rounded-xl bg-primary-500/10 border border-primary-500/20">
                    <svg class="w-5 h-5 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                </div>
                <span class="text-xs font-medium text-surface-500 bg-white/5 px-2.5 py-1 rounded-lg">Total</span>
            </div>
            <p class="text-3xl font-bold text-white"><?= $totalCourses ?></p>
            <p class="text-sm text-surface-400 mt-1">Courses</p>
        </div>

        <div class="bg-surface-900 rounded-2xl border border-white/5 p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="p-2.5 rounded-xl bg-primary-500/10 border border-primary-500/20">
                    <svg class="w-5 h-5 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z"/></svg>
                </div>
                <span class="text-xs font-medium text-surface-500 bg-white/5 px-2.5 py-1 rounded-lg">Total</span>
            </div>
            <p class="text-3xl font-bold text-white"><?= $totalClasses ?></p>
            <p class="text-sm text-surface-400 mt-1">Classes</p>
        </div>

        <div class="bg-surface-900 rounded-2xl border border-white/5 p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="p-2.5 rounded-xl bg-primary-500/10 border border-primary-500/20">
                    <svg class="w-5 h-5 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342"/></svg>
                </div>
                <span class="text-xs font-medium text-surface-500 bg-white/5 px-2.5 py-1 rounded-lg">Total</span>
            </div>
            <p class="text-3xl font-bold text-white"><?= $totalEnrollments ?></p>
            <p class="text-sm text-surface-400 mt-1">Enrollments</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-5">
            <h2 class="text-lg font-semibold text-white mb-4">Recent Users</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-surface-500 border-b border-white/5">
                            <th class="text-left py-3 font-medium">Name</th>
                            <th class="text-left py-3 font-medium">Email</th>
                            <th class="text-left py-3 font-medium">Role</th>
                            <th class="text-left py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($u = $recentUsers->fetch_assoc()): ?>
                        <tr class="border-b border-white/5 hover:bg-white/5 transition-colors">
                            <td class="py-3">
                                <p class="text-white font-medium"><?= htmlspecialchars($u['full_name'] ?: $u['username']) ?></p>
                            </td>
                            <td class="py-3 text-surface-400"><?= htmlspecialchars($u['email']) ?></td>
                            <td class="py-3">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-medium capitalize <?= $u['role'] === 'admin' ? 'bg-primary-500/10 text-primary-400' : ($u['role'] === 'teacher' ? 'bg-blue-500/10 text-blue-400' : 'bg-amber-500/10 text-amber-400') ?>"><?= $u['role'] ?></span>
                            </td>
                            <td class="py-3">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-medium <?= $u['status'] === 'active' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-red-500/10 text-red-400' ?>"><?= $u['status'] ?></span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-surface-900 rounded-2xl border border-white/5 p-5">
            <h2 class="text-lg font-semibold text-white mb-4">Quick Actions</h2>
            <div class="grid grid-cols-2 gap-3">
                <a href="users.php" class="flex items-center gap-3 p-4 rounded-xl bg-white/5 hover:bg-primary-500/10 border border-white/5 hover:border-primary-500/20 transition-all group">
                    <div class="p-2 rounded-lg bg-primary-500/10 group-hover:bg-primary-500/20 transition-colors">
                        <svg class="w-5 h-5 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM4 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 10.374 21c-2.331 0-4.512-.645-6.374-1.766Z"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-white group-hover:text-primary-400 transition-colors">Manage Users</p>
                        <p class="text-xs text-surface-500">Add, edit or deactivate</p>
                    </div>
                </a>
                <a href="courses.php" class="flex items-center gap-3 p-4 rounded-xl bg-white/5 hover:bg-primary-500/10 border border-white/5 hover:border-primary-500/20 transition-all group">
                    <div class="p-2 rounded-lg bg-primary-500/10 group-hover:bg-primary-500/20 transition-colors">
                        <svg class="w-5 h-5 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-white group-hover:text-primary-400 transition-colors">Manage Courses</p>
                        <p class="text-xs text-surface-500">Create and assign courses</p>
                    </div>
                </a>
                <a href="classes.php" class="flex items-center gap-3 p-4 rounded-xl bg-white/5 hover:bg-primary-500/10 border border-white/5 hover:border-primary-500/20 transition-all group">
                    <div class="p-2 rounded-lg bg-primary-500/10 group-hover:bg-primary-500/20 transition-colors">
                        <svg class="w-5 h-5 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-white group-hover:text-primary-400 transition-colors">Manage Classes</p>
                        <p class="text-xs text-surface-500">Organize class groups</p>
                    </div>
                </a>
                <a href="subjects.php" class="flex items-center gap-3 p-4 rounded-xl bg-white/5 hover:bg-primary-500/10 border border-white/5 hover:border-primary-500/20 transition-all group">
                    <div class="p-2 rounded-lg bg-primary-500/10 group-hover:bg-primary-500/20 transition-colors">
                        <svg class="w-5 h-5 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-white group-hover:text-primary-400 transition-colors">Manage Subjects</p>
                        <p class="text-xs text-surface-500">Define subject areas</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
