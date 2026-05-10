<?php require_once __DIR__ . '/../includes/auth.php'; requireRole('student'); $pageTitle = 'Mes Notes'; include __DIR__ . '/../includes/header.php';

$student = getCurrentUser();
$studentId = $student['id'];

$selectedCourseId = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

// Enrolled courses for dropdown
$courses = [];
$stmt = $conn->prepare("SELECT c.id, c.name, c.code FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE e.student_id = ? ORDER BY c.name");
$stmt->bind_param("i", $studentId); $stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $courses[] = $row;
$stmt->close();

$grades = [];
$courseAvg = null;

if ($selectedCourseId > 0) {
    // Check enrollment
    $enrolled = false;
    foreach ($courses as $c) { if ($c['id'] == $selectedCourseId) { $enrolled = true; break; } }

    if ($enrolled) {
        $stmt = $conn->prepare("SELECT a.title, a.type, a.max_score, g.score, g.feedback, g.graded_at, c.name as course_name FROM grades g JOIN enrollments e ON g.enrollment_id = e.id JOIN assignments a ON g.assignment_id = a.id JOIN courses c ON a.course_id = c.id WHERE e.student_id = ? AND a.course_id = ? ORDER BY g.graded_at DESC");
        $stmt->bind_param("ii", $studentId, $selectedCourseId); $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) $grades[] = $row;
        $stmt->close();

        $stmt = $conn->prepare("SELECT COUNT(*) as total, COALESCE(AVG(g.score / a.max_score * 100), 0) as avg_pct FROM grades g JOIN enrollments e ON g.enrollment_id = e.id JOIN assignments a ON g.assignment_id = a.id WHERE e.student_id = ? AND a.course_id = ?");
        $stmt->bind_param("ii", $studentId, $selectedCourseId); $stmt->execute();
        $courseAvg = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
} else {
    // All grades grouped by course
    $stmt = $conn->prepare("SELECT a.title, a.type, a.max_score, g.score, g.feedback, g.graded_at, c.name as course_name, c.id as course_id FROM grades g JOIN enrollments e ON g.enrollment_id = e.id JOIN assignments a ON g.assignment_id = a.id JOIN courses c ON a.course_id = c.id WHERE e.student_id = ? ORDER BY c.name, g.graded_at DESC");
    $stmt->bind_param("i", $studentId); $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) $grades[] = $row;
    $stmt->close();
}
?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <h1 class="text-2xl font-bold text-white">Mes Notes</h1>
        <form method="get" class="flex items-center gap-3">
            <label for="course_id" class="text-sm text-surface-400">Filtrer par cours:</label>
            <select name="course_id" id="course_id" onchange="this.form.submit()" class="bg-surface-900 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-primary-500/50 focus:ring-1 focus:ring-primary-500/30 appearance-none cursor-pointer min-w-[200px]">
                <option value="">Tous les cours</option>
                <?php foreach ($courses as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $selectedCourseId == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['code']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ($courseAvg && $selectedCourseId > 0): ?>
    <div class="bg-surface-900 border border-white/5 rounded-2xl p-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-semibold text-white">Moyenne du cours</h2>
                <p class="text-sm text-surface-400 mt-1">Basée sur <?= $courseAvg['total'] ?> évaluation(s)</p>
            </div>
            <div class="text-right">
                <span class="text-4xl font-bold <?= $courseAvg['avg_pct'] >= 70 ? 'text-primary-400' : ($courseAvg['avg_pct'] >= 50 ? 'text-yellow-400' : 'text-red-400') ?>"><?= round($courseAvg['avg_pct'], 1) ?>%</span>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (empty($grades)): ?>
    <div class="text-center py-16 bg-surface-900 border border-white/5 rounded-2xl">
        <svg class="w-16 h-16 text-surface-700 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1"><path d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z"/></svg>
        <p class="text-surface-400 text-lg">Aucune note disponible.</p>
        <?php if ($selectedCourseId > 0): ?>
        <a href="grades.php" class="text-primary-400 hover:text-primary-300 text-sm mt-2 inline-block">Voir toutes les notes</a>
        <?php endif; ?>
    </div>
    <?php else: ?>
        <?php if ($selectedCourseId == 0): ?>
        <?php
            $grouped = [];
            foreach ($grades as $g) {
                $grouped[$g['course_name']][] = $g;
            }
        ?>
        <?php foreach ($grouped as $courseName => $courseGrades): ?>
        <div class="bg-surface-900 border border-white/5 rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-white/5 bg-surface-950/50">
                <h2 class="font-semibold text-white"><?= htmlspecialchars($courseName) ?></h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-surface-500 text-xs uppercase tracking-wider border-b border-white/5">
                            <th class="text-left py-3 px-5">Devoir</th>
                            <th class="text-left py-3 px-4">Type</th>
                            <th class="text-center py-3 px-4">Note max</th>
                            <th class="text-center py-3 px-4">Obtenu</th>
                            <th class="text-center py-3 px-4">%</th>
                            <th class="text-left py-3 px-4">Feedback</th>
                            <th class="text-right py-3 px-5">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courseGrades as $g): ?>
                        <?php
                            $pct = round($g['score'] / $g['max_score'] * 100, 1);
                            $typeLabels = ['exam' => 'Examen', 'homework' => 'DM', 'quiz' => 'Quiz', 'lab' => 'TP'];
                        ?>
                        <tr class="border-b border-white/5 last:border-0 hover:bg-white/[0.02] transition-colors">
                            <td class="py-3 px-5 font-medium text-white"><?= htmlspecialchars($g['title']) ?></td>
                            <td class="py-3 px-4">
                                <span class="text-xs px-2 py-0.5 rounded-md font-medium bg-surface-800 text-surface-300"><?= $typeLabels[$g['type']] ?? $g['type'] ?></span>
                            </td>
                            <td class="py-3 px-4 text-center text-surface-400"><?= $g['max_score'] ?></td>
                            <td class="py-3 px-4 text-center font-medium text-white"><?= $g['score'] ?></td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-medium <?= $pct >= 70 ? 'bg-primary-500/10 text-primary-400' : ($pct >= 50 ? 'bg-yellow-500/10 text-yellow-400' : 'bg-red-500/10 text-red-400') ?>">
                                    <?= $pct ?>%
                                </span>
                            </td>
                            <td class="py-3 px-4 text-surface-400 max-w-[200px] truncate"><?= htmlspecialchars($g['feedback'] ?? '-') ?></td>
                            <td class="py-3 px-5 text-right text-surface-500"><?= $g['graded_at'] ? date('d/m/Y', strtotime($g['graded_at'])) : '-' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>
        <?php else: ?>
        <div class="bg-surface-900 border border-white/5 rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-surface-500 text-xs uppercase tracking-wider border-b border-white/5">
                            <th class="text-left py-3 px-5">Devoir</th>
                            <th class="text-left py-3 px-4">Type</th>
                            <th class="text-center py-3 px-4">Note max</th>
                            <th class="text-center py-3 px-4">Obtenu</th>
                            <th class="text-center py-3 px-4">%</th>
                            <th class="text-left py-3 px-4">Feedback</th>
                            <th class="text-right py-3 px-5">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grades as $g): ?>
                        <?php
                            $pct = round($g['score'] / $g['max_score'] * 100, 1);
                            $typeLabels = ['exam' => 'Examen', 'homework' => 'DM', 'quiz' => 'Quiz', 'lab' => 'TP'];
                        ?>
                        <tr class="border-b border-white/5 last:border-0 hover:bg-white/[0.02] transition-colors">
                            <td class="py-3 px-5 font-medium text-white"><?= htmlspecialchars($g['title']) ?></td>
                            <td class="py-3 px-4">
                                <span class="text-xs px-2 py-0.5 rounded-md font-medium bg-surface-800 text-surface-300"><?= $typeLabels[$g['type']] ?? $g['type'] ?></span>
                            </td>
                            <td class="py-3 px-4 text-center text-surface-400"><?= $g['max_score'] ?></td>
                            <td class="py-3 px-4 text-center font-medium text-white"><?= $g['score'] ?></td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-medium <?= $pct >= 70 ? 'bg-primary-500/10 text-primary-400' : ($pct >= 50 ? 'bg-yellow-500/10 text-yellow-400' : 'bg-red-500/10 text-red-400') ?>">
                                    <?= $pct ?>%
                                </span>
                            </td>
                            <td class="py-3 px-4 text-surface-400 max-w-[200px] truncate"><?= htmlspecialchars($g['feedback'] ?? '-') ?></td>
                            <td class="py-3 px-5 text-right text-surface-500"><?= $g['graded_at'] ? date('d/m/Y', strtotime($g['graded_at'])) : '-' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
