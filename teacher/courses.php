<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('teacher');
$pageTitle = 'Mes Cours';
include __DIR__ . '/../includes/header.php';

$teacherId = (int)$_SESSION['user_id'];
$courseId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch single course if viewing students
$course = null;
$students = [];
if ($courseId > 0) {
    $cStmt = $conn->prepare("
        SELECT c.*, cl.name AS class_name, s.name AS subject_name
        FROM courses c
        JOIN classes cl ON c.class_id = cl.id
        JOIN subjects s ON c.subject_id = s.id
        WHERE c.id = ? AND c.teacher_id = ?
    ");
    $cStmt->bind_param("ii", $courseId, $teacherId);
    $cStmt->execute();
    $course = $cStmt->get_result()->fetch_assoc();

    if ($course) {
        $sStmt = $conn->prepare("
            SELECT u.id, u.full_name, u.email, u.username, e.id AS enrollment_id, e.status AS enrollment_status
            FROM enrollments e
            JOIN users u ON e.student_id = u.id
            WHERE e.course_id = ? AND e.status = 'active'
            ORDER BY u.full_name
        ");
        $sStmt->bind_param("i", $courseId);
        $sStmt->execute();
        $students = $sStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

// Fetch all courses for grid view
$coursesStmt = $conn->prepare("
    SELECT c.*, cl.name AS class_name, s.name AS subject_name,
        (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'active') AS student_count
    FROM courses c
    JOIN classes cl ON c.class_id = cl.id
    JOIN subjects s ON c.subject_id = s.id
    WHERE c.teacher_id = ?
    ORDER BY c.name
");
$coursesStmt->bind_param("i", $teacherId);
$coursesStmt->execute();
$courses = $coursesStmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="max-w-7xl mx-auto space-y-6">
    <?php if ($course && $courseId > 0): ?>
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
                <a href="/web-project/teacher/courses.php" class="inline-flex items-center gap-1.5 text-sm text-surface-400 hover:text-white transition-colors mb-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="m15 19-7-7 7-7"/></svg>
                    Retour aux cours
                </a>
                <h1 class="text-2xl font-bold text-white"><?= htmlspecialchars($course['name']) ?></h1>
                <p class="text-surface-400 text-sm mt-1"><?= htmlspecialchars($course['class_name']) ?> — <?= htmlspecialchars($course['subject_name']) ?> · <?= htmlspecialchars($course['code']) ?></p>
            </div>
            <div class="flex items-center gap-3">
                <a href="/web-project/teacher/grades.php?course_id=<?= $courseId ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary-500/10 text-primary-400 hover:bg-primary-500/20 transition-colors text-sm font-medium">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z"/></svg>
                    Saisir les notes
                </a>
                <a href="/web-project/teacher/attendance.php?course_id=<?= $courseId ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-surface-800 text-surface-300 hover:bg-surface-700 transition-colors text-sm font-medium border border-white/5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    Marquer présence
                </a>
            </div>
        </div>

        <div class="bg-surface-900 rounded-2xl border border-white/5 overflow-hidden">
            <div class="px-6 py-4 border-b border-white/5 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-white">Élèves inscrits (<?= count($students) ?>)</h3>
            </div>
            <?php if (empty($students)): ?>
                <div class="p-10 text-center">
                    <p class="text-surface-500 text-sm">Aucun élève inscrit dans ce cours.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-white/5">
                                <th class="text-left px-6 py-3 text-surface-400 font-medium">Élève</th>
                                <th class="text-left px-6 py-3 text-surface-400 font-medium">Email</th>
                                <th class="text-left px-6 py-3 text-surface-400 font-medium">Statut</th>
                                <th class="text-right px-6 py-3 text-surface-400 font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            <?php foreach ($students as $student): ?>
                                <tr class="hover:bg-white/5 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-lg bg-primary-500/20 flex items-center justify-center flex-shrink-0">
                                                <span class="text-xs font-bold text-primary-400"><?= strtoupper(substr($student['full_name'], 0, 2)) ?></span>
                                            </div>
                                            <span class="text-white font-medium"><?= htmlspecialchars($student['full_name']) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-surface-400"><?= htmlspecialchars($student['email']) ?></td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1 rounded-full <?= $student['enrollment_status'] === 'active' ? 'bg-primary-500/10 text-primary-400' : 'bg-surface-800 text-surface-400' ?>">
                                            <span class="w-1.5 h-1.5 rounded-full <?= $student['enrollment_status'] === 'active' ? 'bg-primary-400' : 'bg-surface-500' ?>"></span>
                                            <?= ucfirst($student['enrollment_status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="/web-project/teacher/grades.php?course_id=<?= $courseId ?>&student_id=<?= $student['id'] ?>" class="px-3 py-1.5 rounded-lg bg-primary-500/10 text-primary-400 hover:bg-primary-500/20 transition-colors text-xs font-medium">
                                                Notes
                                            </a>
                                            <a href="/web-project/teacher/attendance.php?course_id=<?= $courseId ?>" class="px-3 py-1.5 rounded-lg bg-surface-800 text-surface-300 hover:bg-surface-700 transition-colors text-xs font-medium border border-white/5">
                                                Présence
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div>
            <h1 class="text-2xl font-bold text-white">Mes Cours</h1>
            <p class="text-surface-400 mt-1"><?= count($courses) ?> cours assignés</p>
        </div>

        <?php if (empty($courses)): ?>
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-12 text-center">
                <svg class="w-16 h-16 text-surface-700 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1"><path d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                <p class="text-surface-400 text-sm">Aucun cours assigné pour le moment.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                <?php foreach ($courses as $course): ?>
                    <a href="?id=<?= $course['id'] ?>" class="group bg-surface-900 rounded-2xl border border-white/5 p-6 hover:border-primary-500/30 hover:bg-surface-800/80 transition-all">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-10 h-10 rounded-xl bg-primary-500/20 flex items-center justify-center">
                                <svg class="w-5 h-5 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                            </div>
                            <span class="text-xs font-medium text-surface-500"><?= htmlspecialchars($course['code']) ?></span>
                        </div>
                        <h3 class="text-white font-semibold group-hover:text-primary-400 transition-colors"><?= htmlspecialchars($course['name']) ?></h3>
                        <p class="text-xs text-surface-400 mt-1"><?= htmlspecialchars($course['class_name']) ?> — <?= htmlspecialchars($course['subject_name']) ?></p>
                        <div class="flex items-center gap-3 mt-4 pt-4 border-t border-white/5">
                            <span class="text-xs font-medium text-primary-400 bg-primary-500/10 px-2.5 py-1 rounded-full"><?= $course['student_count'] ?> élève<?= $course['student_count'] > 1 ? 's' : '' ?></span>
                            <span class="text-xs text-surface-500 capitalize"><?= $course['status'] ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
