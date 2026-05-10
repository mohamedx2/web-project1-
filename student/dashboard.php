<?php require_once __DIR__ . '/../includes/auth.php'; requireRole('student'); $pageTitle = 'Tableau de bord'; include __DIR__ . '/../includes/header.php';

$student = getCurrentUser();
$studentId = $student['id'];

// Stats
$stats = [];
$stmt = $conn->prepare("SELECT COUNT(*) as course_count FROM enrollments WHERE student_id = ?");
$stmt->bind_param("i", $studentId); $stmt->execute();
$stats['course_count'] = $stmt->get_result()->fetch_assoc()['course_count'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as grade_count, COALESCE(SUM(score), 0) as total_score, COALESCE(AVG(score / a.max_score * 100), 0) as avg_pct FROM grades g JOIN enrollments e ON g.enrollment_id = e.id JOIN assignments a ON g.assignment_id = a.id WHERE e.student_id = ?");
$stmt->bind_param("i", $studentId); $stmt->execute();
$gstats = $stmt->get_result()->fetch_assoc();
$stats['grade_count'] = $gstats['grade_count'];
$stats['total_score'] = $gstats['total_score'];
$stats['avg_pct'] = round($gstats['avg_pct'], 1);
$stmt->close();

// Enrolled courses with teacher and progress
$courses = [];
$stmt = $conn->prepare("SELECT c.id, c.name, c.code, u.full_name as teacher FROM enrollments e JOIN courses c ON e.course_id = c.id LEFT JOIN users u ON c.teacher_id = u.id WHERE e.student_id = ? ORDER BY c.name");
$stmt->bind_param("i", $studentId); $stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $courses[] = $row;
$stmt->close();

// Recent grades (last 5)
$recentGrades = [];
$stmt = $conn->prepare("SELECT g.score, a.title, a.max_score, c.name as course_name, g.feedback, g.graded_at FROM grades g JOIN enrollments e ON g.enrollment_id = e.id JOIN assignments a ON g.assignment_id = a.id JOIN courses c ON a.course_id = c.id WHERE e.student_id = ? ORDER BY g.graded_at DESC LIMIT 5");
$stmt->bind_param("i", $studentId); $stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $recentGrades[] = $row;
$stmt->close();
?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white">Bienvenue, <?= htmlspecialchars(explode(' ', $student['full_name'] ?? $student['username'])[0]) ?>!</h1>
            <p class="text-surface-400 mt-1">Voici un aperçu de votre progression académique.</p>
        </div>
        <div class="bg-primary-500/10 px-4 py-2 rounded-xl border border-primary-500/20">
            <span class="text-sm text-primary-400 font-medium">Semestre 2 · 2025/2026</span>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-surface-900 border border-white/5 rounded-2xl p-5">
            <div class="flex items-center gap-4">
                <div class="p-3 rounded-xl bg-primary-500/10 border border-primary-500/20">
                    <svg class="w-6 h-6 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                </div>
                <div>
                    <p class="text-sm text-surface-400">Cours inscrits</p>
                    <p class="text-3xl font-bold text-white"><?= $stats['course_count'] ?></p>
                </div>
            </div>
        </div>
        <div class="bg-surface-900 border border-white/5 rounded-2xl p-5">
            <div class="flex items-center gap-4">
                <div class="p-3 rounded-xl bg-primary-500/10 border border-primary-500/20">
                    <svg class="w-6 h-6 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z"/></svg>
                </div>
                <div>
                    <p class="text-sm text-surface-400">Notes totales</p>
                    <p class="text-3xl font-bold text-white"><?= $stats['grade_count'] ?></p>
                </div>
            </div>
        </div>
        <div class="bg-surface-900 border border-white/5 rounded-2xl p-5">
            <div class="flex items-center gap-4">
                <div class="p-3 rounded-xl bg-primary-500/10 border border-primary-500/20">
                    <svg class="w-6 h-6 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
                </div>
                <div>
                    <p class="text-sm text-surface-400">Moyenne générale</p>
                    <p class="text-3xl font-bold <?= $stats['avg_pct'] >= 70 ? 'text-primary-400' : ($stats['avg_pct'] >= 50 ? 'text-yellow-400' : 'text-red-400') ?>"><?= $stats['avg_pct'] ?>%</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-surface-900 border border-white/5 rounded-2xl p-5">
            <h2 class="text-lg font-semibold text-white mb-4">Mes cours</h2>
            <?php if (empty($courses)): ?>
                <p class="text-surface-400 text-sm">Aucun cours inscrit pour le moment.</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($courses as $c): ?>
                    <a href="/web-project/student/courses.php?id=<?= $c['id'] ?>" class="block p-4 rounded-xl bg-surface-950 border border-white/5 hover:border-primary-500/30 transition-all group">
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="font-medium text-white group-hover:text-primary-400 transition-colors"><?= htmlspecialchars($c['name']) ?></h3>
                            <span class="text-xs text-surface-500"><?= htmlspecialchars($c['code']) ?></span>
                        </div>
                        <p class="text-sm text-surface-400 mb-3"><?= htmlspecialchars($c['teacher'] ?? 'Non assigné') ?></p>
                        <div class="flex items-center gap-3">
                            <div class="flex-1 h-2 bg-surface-800 rounded-full overflow-hidden">
                                <div class="h-full bg-primary-500 rounded-full transition-all" style="width: 65%"></div>
                            </div>
                            <span class="text-xs font-medium text-surface-400">En cours</span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="bg-surface-900 border border-white/5 rounded-2xl p-5">
            <h2 class="text-lg font-semibold text-white mb-4">Dernières notes</h2>
            <?php if (empty($recentGrades)): ?>
                <p class="text-surface-400 text-sm">Aucune note pour le moment.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-surface-500 text-xs uppercase tracking-wider border-b border-white/5">
                                <th class="text-left py-2 pr-4">Devoir</th>
                                <th class="text-left py-2 pr-4">Cours</th>
                                <th class="text-right py-2 pr-4">Note</th>
                                <th class="text-right py-2">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentGrades as $g): ?>
                            <?php $pct = round($g['score'] / $g['max_score'] * 100, 1); ?>
                            <tr class="border-b border-white/5 last:border-0 hover:bg-white/[0.02] transition-colors">
                                <td class="py-3 pr-4">
                                    <p class="text-white font-medium"><?= htmlspecialchars($g['title']) ?></p>
                                </td>
                                <td class="py-3 pr-4 text-surface-400"><?= htmlspecialchars($g['course_name']) ?></td>
                                <td class="py-3 pr-4 text-right">
                                    <span class="font-medium text-white"><?= $g['score'] ?>/<?= $g['max_score'] ?></span>
                                </td>
                                <td class="py-3 text-right">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-medium <?= $pct >= 70 ? 'bg-primary-500/10 text-primary-400' : ($pct >= 50 ? 'bg-yellow-500/10 text-yellow-400' : 'bg-red-500/10 text-red-400') ?>">
                                        <?= $pct ?>%
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
