<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('teacher');
$pageTitle = 'Marquer les présences';
include __DIR__ . '/../includes/header.php';

$teacherId = (int)$_SESSION['user_id'];
$message = '';
$error = '';

// Get all teacher's courses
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
$selectedDate = isset($_GET['date']) ? $_GET['date'] : (isset($_POST['date']) ? $_POST['date'] : date('Y-m-d'));

// Verify course belongs to teacher
$selectedCourse = null;
$enrollments = [];
$existingAttendance = [];
if ($selectedCourseId > 0) {
    foreach ($courses as $c) {
        if ($c['id'] == $selectedCourseId) {
            $selectedCourse = $c;
            break;
        }
    }

    if ($selectedCourse) {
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

        // Fetch existing attendance for this date
        $attStmt = $conn->prepare("
            SELECT enrollment_id, status
            FROM attendance
            WHERE enrollment_id IN (
                SELECT id FROM enrollments WHERE course_id = ? AND status = 'active'
            ) AND date = ?
        ");
        $attStmt->bind_param("is", $selectedCourseId, $selectedDate);
        $attStmt->execute();
        $attResult = $attStmt->get_result();
        while ($row = $attResult->fetch_assoc()) {
            $existingAttendance[(int)$row['enrollment_id']] = $row['status'];
        }
    }
}

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_attendance') {
    $courseId = (int)$_POST['course_id'];
    $date = $_POST['date'] ?? date('Y-m-d');

    if (empty($date)) {
        $error = 'Veuillez sélectionner une date.';
    } elseif (!isset($_POST['attendance']) || !is_array($_POST['attendance'])) {
        $error = 'Aucune donnée de présence reçue.';
    } else {
        $count = 0;
        foreach ($_POST['attendance'] as $enrollmentId => $status) {
            $enrollmentId = (int)$enrollmentId;
            $status = in_array($status, ['present', 'absent', 'late', 'excused']) ? $status : 'present';

            // Upsert attendance
            $checkStmt = $conn->prepare("SELECT id FROM attendance WHERE enrollment_id = ? AND date = ?");
            $checkStmt->bind_param("is", $enrollmentId, $date);
            $checkStmt->execute();
            $existing = $checkStmt->get_result()->fetch_assoc();

            if ($existing) {
                $upStmt = $conn->prepare("UPDATE attendance SET status = ?, marked_by = ?, marked_at = NOW() WHERE id = ?");
                $upStmt->bind_param("sii", $status, $teacherId, $existing['id']);
                $upStmt->execute();
            } else {
                $insStmt = $conn->prepare("INSERT INTO attendance (enrollment_id, date, status, marked_by) VALUES (?, ?, ?, ?)");
                $insStmt->bind_param("issi", $enrollmentId, $date, $status, $teacherId);
                $insStmt->execute();
            }
            $count++;
        }
        $message = "Présences enregistrées pour $count élève(s) à la date du " . date('d/m/Y', strtotime($date)) . ".";
        // Refresh
        $selectedDate = $date;
        $selectedCourseId = $courseId;

        // Refetch attendance
        $attStmt = $conn->prepare("
            SELECT enrollment_id, status
            FROM attendance
            WHERE enrollment_id IN (
                SELECT id FROM enrollments WHERE course_id = ? AND status = 'active'
            ) AND date = ?
        ");
        $attStmt->bind_param("is", $selectedCourseId, $selectedDate);
        $attStmt->execute();
        $attResult = $attStmt->get_result();
        $existingAttendance = [];
        while ($row = $attResult->fetch_assoc()) {
            $existingAttendance[(int)$row['enrollment_id']] = $row['status'];
        }
    }
}
?>

<div class="max-w-7xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Marquer les présences</h1>
        <p class="text-surface-400 mt-1">Sélectionnez un cours et une date pour enregistrer les présences.</p>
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
            <div class="flex-1 min-w-[200px]">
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
            <div class="flex-1 min-w-[180px]">
                <label for="date" class="block text-sm font-medium text-surface-400 mb-1.5">Date</label>
                <input type="date" name="date" id="date" value="<?= htmlspecialchars($selectedDate) ?>" onchange="this.form.submit()" class="w-full px-4 py-2.5 rounded-xl bg-surface-800 border border-white/10 text-white focus:border-primary-500/50 focus:ring-1 focus:ring-primary-500/30 outline-none transition-all">
            </div>
        </div>
    </form>

    <?php if ($selectedCourse && !empty($enrollments)): ?>
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-semibold text-white"><?= htmlspecialchars($selectedCourse['name']) ?></h3>
                    <p class="text-sm text-surface-400"><?= htmlspecialchars($selectedCourse['class_name']) ?> — <?= date('d/m/Y', strtotime($selectedDate)) ?></p>
                </div>
                <?php if (!empty($existingAttendance)): ?>
                    <span class="text-xs font-medium text-primary-400 bg-primary-500/10 px-3 py-1.5 rounded-full">Déjà enregistré</span>
                <?php endif; ?>
            </div>

            <form method="post">
                <input type="hidden" name="action" value="save_attendance">
                <input type="hidden" name="course_id" value="<?= $selectedCourseId ?>">
                <input type="hidden" name="date" value="<?= htmlspecialchars($selectedDate) ?>">

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-white/5">
                                <th class="text-left px-4 py-3 text-surface-400 font-medium">Élève</th>
                                <th class="text-center px-2 py-3 text-surface-400 font-medium">Présent</th>
                                <th class="text-center px-2 py-3 text-surface-400 font-medium">Absent</th>
                                <th class="text-center px-2 py-3 text-surface-400 font-medium">Retard</th>
                                <th class="text-center px-2 py-3 text-surface-400 font-medium">Excusé</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            <?php foreach ($enrollments as $enrollment): ?>
                                <?php
                                $currentStatus = $existingAttendance[(int)$enrollment['enrollment_id']] ?? 'present';
                                ?>
                                <tr class="hover:bg-white/5 transition-colors">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-lg bg-primary-500/20 flex items-center justify-center flex-shrink-0">
                                                <span class="text-xs font-bold text-primary-400"><?= strtoupper(substr($enrollment['full_name'], 0, 2)) ?></span>
                                            </div>
                                            <span class="text-white font-medium"><?= htmlspecialchars($enrollment['full_name']) ?></span>
                                        </div>
                                    </td>
                                    <?php
                                    $statuses = ['present', 'absent', 'late', 'excused'];
                                    $labels = ['Présent', 'Absent', 'Retard', 'Excusé'];
                                    $colors = ['present' => 'text-primary-400 border-primary-500/30 bg-primary-500/10',
                                               'absent' => 'text-red-400 border-red-500/30 bg-red-500/10',
                                               'late' => 'text-amber-400 border-amber-500/30 bg-amber-500/10',
                                               'excused' => 'text-blue-400 border-blue-500/30 bg-blue-500/10'];
                                    ?>
                                    <?php foreach ($statuses as $i => $status): ?>
                                        <td class="px-2 py-3 text-center">
                                            <label class="relative inline-flex items-center justify-center">
                                                <input type="radio" name="attendance[<?= $enrollment['enrollment_id'] ?>]" value="<?= $status ?>"
                                                    <?= $currentStatus === $status ? 'checked' : '' ?>
                                                    class="peer sr-only">
                                                <span class="block cursor-pointer px-3 py-1.5 rounded-lg text-xs font-medium border border-transparent transition-all
                                                    peer-checked:<?= $colors[$status] ?>
                                                    <?= $currentStatus === $status ? $colors[$status] : 'text-surface-500 border-white/5 hover:border-white/20 hover:text-surface-300' ?>">
                                                    <?= $labels[$i] ?>
                                                </span>
                                            </label>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3 pt-4 border-t border-white/5">
                    <span class="text-xs text-surface-500"><?= count($enrollments) ?> élève<?= count($enrollments) > 1 ? 's' : '' ?></span>
                    <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-primary-500 hover:bg-primary-600 text-white font-medium text-sm transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="m4.5 12.75 6 6 9-13.5"/></svg>
                        Enregistrer les présences
                    </button>
                </div>
            </form>
        </div>
    <?php elseif ($selectedCourse && empty($enrollments)): ?>
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-10 text-center">
            <p class="text-surface-400 text-sm">Aucun élève inscrit dans ce cours.</p>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
