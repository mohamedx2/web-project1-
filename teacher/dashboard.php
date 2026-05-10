<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('teacher');
$pageTitle = 'Tableau de bord';
include __DIR__ . '/../includes/header.php';

$user = getCurrentUser();
$teacherId = (int)$_SESSION['user_id'];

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

$courseCount = count($courses);

$totalStudents = 0;
$pendingGrades = 0;

if ($courseCount > 0) {
    $tsStmt = $conn->prepare("
        SELECT COUNT(DISTINCT e.student_id) AS total
        FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        WHERE c.teacher_id = ? AND e.status = 'active'
    ");
    $tsStmt->bind_param("i", $teacherId);
    $tsStmt->execute();
    $totalStudents = (int)$tsStmt->get_result()->fetch_assoc()['total'];

    $pgStmt = $conn->prepare("
        SELECT COUNT(*) AS pending
        FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        JOIN assignments a ON a.course_id = c.id
        WHERE c.teacher_id = ? AND e.status = 'active'
            AND NOT EXISTS (
                SELECT 1 FROM grades g
                WHERE g.enrollment_id = e.id AND g.assignment_id = a.id
            )
    ");
    $pgStmt->bind_param("i", $teacherId);
    $pgStmt->execute();
    $pendingGrades = (int)$pgStmt->get_result()->fetch_assoc()['pending'];
}
?>

<div class="max-w-7xl mx-auto space-y-8">
    <div>
        <h1 class="text-2xl sm:text-3xl font-bold text-white">
            Bonjour, <?= htmlspecialchars(explode(' ', $user['full_name'] ?? $user['username'])[0]) ?> 👋
        </h1>
        <p class="text-surface-400 mt-1">Voici un aperçu de vos activités pédagogiques.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-surface-400">Mes Cours</p>
                    <p class="text-3xl font-bold text-white mt-1"><?= $courseCount ?></p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-primary-500/20 flex items-center justify-center">
                    <svg class="w-6 h-6 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                </div>
            </div>
        </div>

        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-surface-400">Total Élèves</p>
                    <p class="text-3xl font-bold text-white mt-1"><?= $totalStudents ?></p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-primary-500/20 flex items-center justify-center">
                    <svg class="w-6 h-6 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                </div>
            </div>
        </div>

        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-surface-400">Notes en Attente</p>
                    <p class="text-3xl font-bold text-white mt-1"><?= $pendingGrades ?></p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-500/20 flex items-center justify-center">
                    <svg class="w-6 h-6 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z"/></svg>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <h3 class="text-lg font-semibold text-white mb-4">Mes Cours</h3>
            <?php if (empty($courses)): ?>
                <p class="text-surface-500 text-sm">Aucun cours assigné pour le moment.</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($courses as $course): ?>
                        <a href="/web-project/teacher/courses.php?id=<?= $course['id'] ?>" class="block p-4 rounded-xl bg-white/5 hover:bg-white/10 transition-colors border border-white/5">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-white"><?= htmlspecialchars($course['name']) ?></p>
                                    <p class="text-xs text-surface-400 mt-0.5"><?= htmlspecialchars($course['class_name']) ?> — <?= htmlspecialchars($course['subject_name']) ?></p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-medium text-primary-400 bg-primary-500/10 px-2.5 py-1 rounded-full"><?= $course['student_count'] ?> élèves</span>
                                    <svg class="w-4 h-4 text-surface-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="m9 5 7 7-7 7"/></svg>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <h3 class="text-lg font-semibold text-white mb-4">Activité Récente</h3>
            <div class="flex flex-col items-center justify-center py-10 text-center">
                <svg class="w-12 h-12 text-surface-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1"><path d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
                <p class="text-surface-500 text-sm">Les données d'activité récente apparaîtront ici.</p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
