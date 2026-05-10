<?php require_once __DIR__ . '/../includes/auth.php'; requireRole('student'); $pageTitle = 'Mes Cours'; include __DIR__ . '/../includes/header.php';

$student = getCurrentUser();
$studentId = $student['id'];

$courseId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get enrolled courses
$courses = [];
$stmt = $conn->prepare("SELECT c.id, c.name, c.code, c.description, u.full_name as teacher, cl.name as class_name FROM enrollments e JOIN courses c ON e.course_id = c.id LEFT JOIN users u ON c.teacher_id = u.id LEFT JOIN classes cl ON c.class_id = cl.id WHERE e.student_id = ? ORDER BY c.name");
$stmt->bind_param("i", $studentId); $stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $courses[] = $row;
$stmt->close();

$enrolledIds = array_column($courses, 'id');
$isEnrolled = $courseId > 0 && in_array($courseId, $enrolledIds);

$selectedCourse = null;
$assignments = [];
$gradeSummary = null;
$attendanceRecords = [];

if ($isEnrolled) {
    foreach ($courses as $c) {
        if ($c['id'] == $courseId) { $selectedCourse = $c; break; }
    }

    // Assignments
    $stmt = $conn->prepare("SELECT a.id, a.title, a.type, a.max_score, a.due_date, g.score, g.feedback, g.graded_at FROM assignments a LEFT JOIN grades g ON a.id = g.assignment_id LEFT JOIN enrollments e ON g.enrollment_id = e.id AND e.student_id = ? WHERE a.course_id = ? ORDER BY a.due_date ASC");
    $stmt->bind_param("ii", $studentId, $courseId); $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) $assignments[] = $row;
    $stmt->close();

    // Grade summary for this course
    $stmt = $conn->prepare("SELECT COUNT(*) as total, COALESCE(SUM(g.score),0) as total_score, COALESCE(SUM(a.max_score),0) as total_max, COALESCE(AVG(g.score / a.max_score * 100),0) as avg_pct FROM grades g JOIN enrollments e ON g.enrollment_id = e.id JOIN assignments a ON g.assignment_id = a.id WHERE e.student_id = ? AND a.course_id = ?");
    $stmt->bind_param("ii", $studentId, $courseId); $stmt->execute();
    $gradeSummary = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Attendance
    $stmt = $conn->prepare("SELECT at.date, at.status FROM attendance at JOIN enrollments e ON at.enrollment_id = e.id WHERE e.student_id = ? AND e.course_id = ? ORDER BY at.date DESC LIMIT 20");
    $stmt->bind_param("ii", $studentId, $courseId); $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) $attendanceRecords[] = $row;
    $stmt->close();
}
?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-white">Mes Cours</h1>
        <?php if ($selectedCourse): ?>
        <a href="/web-project/student/courses.php" class="text-sm text-primary-400 hover:text-primary-300 transition-colors flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
            Retour à la liste
        </a>
        <?php endif; ?>
    </div>

    <?php if ($selectedCourse): ?>
    <div class="space-y-6">
        <div class="bg-surface-900 border border-white/5 rounded-2xl p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
                <div>
                    <h2 class="text-xl font-bold text-white"><?= htmlspecialchars($selectedCourse['name']) ?></h2>
                    <p class="text-sm text-surface-400 mt-1"><?= htmlspecialchars($selectedCourse['code']) ?></p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-primary-500/10 text-primary-400 text-sm font-medium border border-primary-500/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    En cours
                </span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="flex items-center gap-2 text-surface-400">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                    <span>Enseignant: <strong class="text-surface-200"><?= htmlspecialchars($selectedCourse['teacher'] ?? 'Non assigné') ?></strong></span>
                </div>
                <div class="flex items-center gap-2 text-surface-400">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z"/></svg>
                    <span>Classe: <strong class="text-surface-200"><?= htmlspecialchars($selectedCourse['class_name'] ?? 'N/A') ?></strong></span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-surface-900 border border-white/5 rounded-2xl p-5">
                <h2 class="text-lg font-semibold text-white mb-4">Devoirs et évaluations</h2>
                <?php if (empty($assignments)): ?>
                    <p class="text-surface-400 text-sm">Aucun devoir pour ce cours.</p>
                <?php else: ?>
                    <div class="space-y-2">
                        <?php foreach ($assignments as $a): ?>
                        <?php
                            $pct = $a['score'] ? round($a['score'] / $a['max_score'] * 100, 1) : null;
                            $typeLabels = ['exam' => 'Examen', 'homework' => 'DM', 'quiz' => 'Quiz', 'lab' => 'TP'];
                            $typeColors = ['exam' => 'bg-purple-500/10 text-purple-400', 'homework' => 'bg-blue-500/10 text-blue-400', 'quiz' => 'bg-yellow-500/10 text-yellow-400', 'lab' => 'bg-cyan-500/10 text-cyan-400'];
                        ?>
                        <div class="flex items-center justify-between p-3 rounded-xl bg-surface-950 border border-white/5">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-sm font-medium text-white truncate"><?= htmlspecialchars($a['title']) ?></span>
                                    <span class="text-xs px-1.5 py-0.5 rounded-md font-medium <?= $typeColors[$a['type']] ?? 'bg-surface-800 text-surface-400' ?>"><?= $typeLabels[$a['type']] ?? $a['type'] ?></span>
                                </div>
                                <div class="flex items-center gap-3 text-xs text-surface-500">
                                    <span>Note max: <?= $a['max_score'] ?></span>
                                    <?php if ($a['due_date']): ?>
                                    <span>À rendre: <?= date('d/m/Y', strtotime($a['due_date'])) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="ml-3 text-right flex-shrink-0">
                                <?php if ($a['score'] !== null): ?>
                                    <span class="text-sm font-semibold text-white"><?= $a['score'] ?>/<?= $a['max_score'] ?></span>
                                    <span class="block text-xs <?= ($pct ?? 0) >= 70 ? 'text-primary-400' : (($pct ?? 0) >= 50 ? 'text-yellow-400' : 'text-red-400') ?>"><?= $pct ?>%</span>
                                <?php else: ?>
                                    <span class="text-xs text-surface-500">En attente</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="space-y-6">
                <div class="bg-surface-900 border border-white/5 rounded-2xl p-5">
                    <h2 class="text-lg font-semibold text-white mb-4">Résumé des notes</h2>
                    <?php if ($gradeSummary && $gradeSummary['total'] > 0): ?>
                    <div class="space-y-4">
                        <div class="flex items-center justify-center">
                            <div class="relative w-28 h-28">
                                <svg class="w-28 h-28 -rotate-90" viewBox="0 0 36 36">
                                    <circle cx="18" cy="18" r="16" fill="none" class="stroke-surface-800" stroke-width="3"/>
                                    <circle cx="18" cy="18" r="16" fill="none" class="stroke-primary-500" stroke-width="3" stroke-dasharray="<?= round($gradeSummary['avg_pct'] * 1.005, 0) ?> 100" stroke-linecap="round"/>
                                </svg>
                                <span class="absolute inset-0 flex items-center justify-center text-2xl font-bold text-white"><?= round($gradeSummary['avg_pct'], 0) ?>%</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-3 text-center text-sm">
                            <div>
                                <p class="text-2xl font-bold text-white"><?= $gradeSummary['total'] ?></p>
                                <p class="text-surface-400 text-xs">Devoirs</p>
                            </div>
                            <div>
                                <p class="text-2xl font-bold text-white"><?= $gradeSummary['total_score'] ?></p>
                                <p class="text-surface-400 text-xs">Total obtenu</p>
                            </div>
                            <div>
                                <p class="text-2xl font-bold text-white"><?= $gradeSummary['total_max'] ?></p>
                                <p class="text-surface-400 text-xs">Total possible</p>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <p class="text-surface-400 text-sm">Aucune note pour ce cours.</p>
                    <?php endif; ?>
                </div>

                <div class="bg-surface-900 border border-white/5 rounded-2xl p-5">
                    <h2 class="text-lg font-semibold text-white mb-4">Présences</h2>
                    <?php if (empty($attendanceRecords)): ?>
                    <p class="text-surface-400 text-sm">Aucun enregistrement de présence.</p>
                    <?php else: ?>
                    <?php
                        $totalSessions = count($attendanceRecords);
                        $presentCount = count(array_filter($attendanceRecords, fn($a) => $a['status'] === 'present'));
                        $lateCount = count(array_filter($attendanceRecords, fn($a) => $a['status'] === 'late'));
                        $absentCount = count(array_filter($attendanceRecords, fn($a) => $a['status'] === 'absent'));
                    ?>
                    <div class="grid grid-cols-3 gap-3 mb-4">
                        <div class="text-center p-3 rounded-xl bg-primary-500/5 border border-primary-500/10">
                            <p class="text-lg font-bold text-primary-400"><?= $presentCount ?></p>
                            <p class="text-xs text-surface-400">Présent</p>
                        </div>
                        <div class="text-center p-3 rounded-xl bg-yellow-500/5 border border-yellow-500/10">
                            <p class="text-lg font-bold text-yellow-400"><?= $lateCount ?></p>
                            <p class="text-xs text-surface-400">Retard</p>
                        </div>
                        <div class="text-center p-3 rounded-xl bg-red-500/5 border border-red-500/10">
                            <p class="text-lg font-bold text-red-400"><?= $absentCount ?></p>
                            <p class="text-xs text-surface-400">Absent</p>
                        </div>
                    </div>
                    <div class="space-y-1">
                        <?php foreach ($attendanceRecords as $a): ?>
                        <?php
                            $statusColors = ['present' => 'text-primary-400 bg-primary-500/10', 'absent' => 'text-red-400 bg-red-500/10', 'late' => 'text-yellow-400 bg-yellow-500/10', 'excused' => 'text-blue-400 bg-blue-500/10'];
                            $statusLabels = ['present' => 'Présent', 'absent' => 'Absent', 'late' => 'Retard', 'excused' => 'Excusé'];
                        ?>
                        <div class="flex items-center justify-between py-2 px-3 rounded-lg bg-surface-950 border border-white/5 text-sm">
                            <span class="text-surface-300"><?= date('d/m/Y', strtotime($a['date'])) ?></span>
                            <span class="text-xs px-2 py-0.5 rounded-md font-medium <?= $statusColors[$a['status']] ?? 'text-surface-400 bg-surface-800' ?>"><?= $statusLabels[$a['status']] ?? $a['status'] ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (empty($courses)): ?>
        <div class="col-span-full text-center py-16 bg-surface-900 border border-white/5 rounded-2xl">
            <svg class="w-16 h-16 text-surface-700 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1"><path d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
            <p class="text-surface-400 text-lg">Aucun cours pour le moment.</p>
        </div>
        <?php else: ?>
            <?php foreach ($courses as $c): ?>
            <a href="?id=<?= $c['id'] ?>" class="block bg-surface-900 border border-white/5 rounded-2xl p-5 hover:border-primary-500/30 transition-all group">
                <div class="flex items-start justify-between mb-3">
                    <div class="p-2 rounded-xl bg-primary-500/10 border border-primary-500/20">
                        <svg class="w-5 h-5 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                    </div>
                    <span class="text-xs font-mono text-surface-500 bg-surface-950 px-2 py-1 rounded-lg"><?= htmlspecialchars($c['code']) ?></span>
                </div>
                <h3 class="font-semibold text-white group-hover:text-primary-400 transition-colors"><?= htmlspecialchars($c['name']) ?></h3>
                <div class="mt-3 space-y-2 text-sm text-surface-400">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                        <span><?= htmlspecialchars($c['teacher'] ?? 'Non assigné') ?></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z"/></svg>
                        <span><?= htmlspecialchars($c['class_name'] ?? 'N/A') ?></span>
                    </div>
                </div>
                <div class="mt-4 text-xs text-surface-500">En cours</div>
            </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
