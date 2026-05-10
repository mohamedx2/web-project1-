<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('teacher');
$pageTitle = 'Saisie des notes';
include __DIR__ . '/../includes/header.php';

$teacherId = (int)$_SESSION['user_id'];
$message = '';
$error = '';

// Get all teacher's courses for dropdown
$coursesStmt = $conn->prepare("
    SELECT c.*, cl.name AS class_name, s.name AS subject_name
    FROM courses c
    JOIN classes cl ON c.class_id = cl.id
    JOIN subjects s ON c.subject_id = s.id
    WHERE c.teacher_id = ?
    ORDER BY c.name
");
$coursesStmt->bind_param("i", $teacherId);
$coursesStmt->execute();
$courses = $coursesStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$selectedCourseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : (isset($_POST['course_id']) ? (int)$_POST['course_id'] : 0);

// Verify course belongs to teacher
$selectedCourse = null;
$enrollments = [];
$assignments = [];
if ($selectedCourseId > 0) {
    foreach ($courses as $c) {
        if ($c['id'] == $selectedCourseId) {
            $selectedCourse = $c;
            break;
        }
    }

    if ($selectedCourse) {
        $aStmt = $conn->prepare("SELECT * FROM assignments WHERE course_id = ? ORDER BY title");
        $aStmt->bind_param("i", $selectedCourseId);
        $aStmt->execute();
        $assignments = $aStmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $eStmt = $conn->prepare("
            SELECT e.id AS enrollment_id, u.id AS student_id, u.full_name, u.username
            FROM enrollments e
            JOIN users u ON e.student_id = u.id
            WHERE e.course_id = ? AND e.status = 'active'
            ORDER BY u.full_name
        ");
        $eStmt->bind_param("i", $selectedCourseId);
        $eStmt->execute();
        $enrollments = $eStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

// Handle grade submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_grade') {
    $enrollmentId = (int)$_POST['enrollment_id'];
    $assignmentId = (int)$_POST['assignment_id'];
    $score = $_POST['score'] !== '' ? (float)$_POST['score'] : null;
    $feedback = trim($_POST['feedback'] ?? '');

    if (!$enrollmentId || !$assignmentId) {
        $error = 'Veuillez sélectionner un élève et un devoir.';
    } elseif ($score !== null && ($score < 0 || $score > 999.99)) {
        $error = 'La note doit être comprise entre 0 et 999.99.';
    } else {
        // Check if grade already exists
        $checkStmt = $conn->prepare("SELECT id FROM grades WHERE enrollment_id = ? AND assignment_id = ?");
        $checkStmt->bind_param("ii", $enrollmentId, $assignmentId);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();

        if ($existing) {
            $upStmt = $conn->prepare("UPDATE grades SET score = ?, feedback = ?, graded_by = ?, graded_at = NOW() WHERE id = ?");
            $upStmt->bind_param("dsii", $score, $feedback, $teacherId, $existing['id']);
            $upStmt->execute();
            $message = 'Note mise à jour avec succès.';
        } else {
            $insStmt = $conn->prepare("INSERT INTO grades (enrollment_id, assignment_id, score, feedback, graded_by) VALUES (?, ?, ?, ?, ?)");
            $insStmt->bind_param("iidsi", $enrollmentId, $assignmentId, $score, $feedback, $teacherId);
            $insStmt->execute();
            $message = 'Note ajoutée avec succès.';
        }
    }
}

// Fetch existing grades for display
$grades = [];
if ($selectedCourse && !empty($enrollments) && !empty($assignments)) {
    $enrollmentIds = array_column($enrollments, 'enrollment_id');
    $assignmentIds = array_column($assignments, 'id');
    if (!empty($enrollmentIds) && !empty($assignmentIds)) {
        $placeholders = implode(',', array_fill(0, count($enrollmentIds), '?'));
        $gStmt = $conn->prepare("
            SELECT g.*, e.id AS enrollment_id, a.title AS assignment_title
            FROM grades g
            JOIN enrollments e ON g.enrollment_id = e.id
            JOIN assignments a ON g.assignment_id = a.id
            WHERE e.course_id = ? AND g.enrollment_id IN ($placeholders)
            ORDER BY e.id, a.title
        ");
        $types = str_repeat('i', count($enrollmentIds) + 1);
        $params = array_merge([$selectedCourseId], $enrollmentIds);
        $gStmt->bind_param($types, ...$params);
        $gStmt->execute();
        $gradesResult = $gStmt->get_result();
        while ($row = $gradesResult->fetch_assoc()) {
            $grades[$row['enrollment_id']][$row['assignment_id']] = $row;
        }
    }
}
?>

<div class="max-w-7xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Saisie des notes</h1>
        <p class="text-surface-400 mt-1">Sélectionnez un cours pour gérer les notes des élèves.</p>
    </div>

    <?php if ($message): ?>
        <div class="flex items-center gap-3 p-4 rounded-xl bg-primary-500/10 border border-primary-500/20 text-primary-300 text-sm">
            <svg class="w-5 h-5 flex-shrink-0 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="flex items-center gap-3 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-300 text-sm">
            <svg class="w-5 h-5 flex-shrink-0 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="get" class="bg-surface-900 rounded-2xl border border-white/5 p-6">
        <div class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[250px]">
                <label for="course_id" class="block text-sm font-medium text-surface-400 mb-1.5">Cours</label>
                <select name="course_id" id="course_id" onchange="this.form.submit()" class="w-full px-4 py-2.5 rounded-xl bg-surface-800 border border-white/10 text-white focus:border-primary-500/50 focus:ring-1 focus:ring-primary-500/30 outline-none transition-all appearance-none cursor-pointer">
                    <option value="">— Sélectionnez un cours —</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?= $course['id'] ?>" <?= $selectedCourseId === (int)$course['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($course['name']) ?> (<?= htmlspecialchars($course['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($selectedCourse): ?>
                <div class="text-sm text-surface-400 py-2.5">
                    <span class="text-white font-medium"><?= count($enrollments) ?></span> élève<?= count($enrollments) > 1 ? 's' : '' ?> ·
                    <span class="text-white font-medium"><?= count($assignments) ?></span> devoir<?= count($assignments) > 1 ? 's' : '' ?>
                </div>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($selectedCourse && !empty($enrollments) && !empty($assignments)): ?>
        <div class="bg-surface-900 rounded-2xl border border-white/5 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-white/5 bg-surface-900/50">
                            <th class="text-left px-4 py-3 text-surface-400 font-medium sticky left-0 bg-surface-900">Élève</th>
                            <?php foreach ($assignments as $assignment): ?>
                                <th class="text-center px-3 py-3 text-surface-400 font-medium min-w-[100px]">
                                    <div class="text-xs"><?= htmlspecialchars($assignment['title']) ?></div>
                                    <div class="text-[10px] text-surface-500">/<?= rtrim(rtrim(number_format($assignment['max_score'], 2), '0'), '.') ?></div>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach ($enrollments as $enrollment): ?>
                            <tr class="hover:bg-white/5 transition-colors">
                                <td class="px-4 py-3 text-white font-medium sticky left-0 bg-surface-900/80 backdrop-blur-sm"><?= htmlspecialchars($enrollment['full_name']) ?></td>
                                <?php foreach ($assignments as $assignment): ?>
                                    <?php
                                    $grade = $grades[$enrollment['enrollment_id']][$assignment['id']] ?? null;
                                    ?>
                                    <td class="px-3 py-3 text-center">
                                        <?php if ($grade): ?>
                                            <span class="inline-flex items-center justify-center w-full font-medium <?= (float)$grade['score'] >= ((float)$assignment['max_score'] * 0.5) ? 'text-primary-400' : 'text-red-400' ?>">
                                                <?= rtrim(rtrim(number_format((float)$grade['score'], 2), '0'), '.') ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-surface-600">—</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <h3 class="text-lg font-semibold text-white mb-4">Ajouter / Modifier une note</h3>
            <form method="post" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <input type="hidden" name="action" value="save_grade">
                <input type="hidden" name="course_id" value="<?= $selectedCourseId ?>">

                <div>
                    <label for="enrollment_id" class="block text-sm font-medium text-surface-400 mb-1.5">Élève</label>
                    <select name="enrollment_id" id="enrollment_id" required class="w-full px-4 py-2.5 rounded-xl bg-surface-800 border border-white/10 text-white focus:border-primary-500/50 focus:ring-1 focus:ring-primary-500/30 outline-none transition-all appearance-none cursor-pointer">
                        <option value="">— Sélectionnez —</option>
                        <?php foreach ($enrollments as $enrollment): ?>
                            <option value="<?= $enrollment['enrollment_id'] ?>" <?= (isset($_GET['student_id']) && (int)$_GET['student_id'] === (int)$enrollment['student_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($enrollment['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="assignment_id" class="block text-sm font-medium text-surface-400 mb-1.5">Devoir</label>
                    <select name="assignment_id" id="assignment_id" required class="w-full px-4 py-2.5 rounded-xl bg-surface-800 border border-white/10 text-white focus:border-primary-500/50 focus:ring-1 focus:ring-primary-500/30 outline-none transition-all appearance-none cursor-pointer">
                        <option value="">— Sélectionnez —</option>
                        <?php foreach ($assignments as $assignment): ?>
                            <option value="<?= $assignment['id'] ?>">
                                <?= htmlspecialchars($assignment['title']) ?> (max <?= rtrim(rtrim(number_format($assignment['max_score'], 2), '0'), '.') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="score" class="block text-sm font-medium text-surface-400 mb-1.5">Note</label>
                    <input type="number" step="0.01" min="0" max="999.99" name="score" id="score" required class="w-full px-4 py-2.5 rounded-xl bg-surface-800 border border-white/10 text-white placeholder-surface-500 focus:border-primary-500/50 focus:ring-1 focus:ring-primary-500/30 outline-none transition-all">
                </div>

                <div class="sm:col-span-2">
                    <label for="feedback" class="block text-sm font-medium text-surface-400 mb-1.5">Feedback (optionnel)</label>
                    <input type="text" name="feedback" id="feedback" class="w-full px-4 py-2.5 rounded-xl bg-surface-800 border border-white/10 text-white placeholder-surface-500 focus:border-primary-500/50 focus:ring-1 focus:ring-primary-500/30 outline-none transition-all" placeholder="Commentaire...">
                </div>

                <div class="sm:col-span-5 flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-primary-500 hover:bg-primary-600 text-white font-medium text-sm transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="m4.5 12.75 6 6 9-13.5"/></svg>
                        Enregistrer
                    </button>
                </div>
            </form>
        </div>
    <?php elseif ($selectedCourse && empty($enrollments)): ?>
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-10 text-center">
            <p class="text-surface-400 text-sm">Aucun élève inscrit dans ce cours.</p>
        </div>
    <?php elseif ($selectedCourse && empty($assignments)): ?>
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-10 text-center">
            <p class="text-surface-400 text-sm">Aucun devoir défini pour ce cours.</p>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
