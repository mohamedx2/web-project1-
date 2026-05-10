<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
$pageTitle = 'Manage Courses';
include __DIR__ . '/../includes/header.php';

$editCourse = null;
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add' || $_POST['action'] === 'edit') {
            $name = trim($_POST['name']);
            $code = trim($_POST['code']);
            $description = trim($_POST['description']);
            $teacher_id = (int)$_POST['teacher_id'];
            $subject_id = (int)$_POST['subject_id'];
            $class_id = (int)$_POST['class_id'];
            $credits = (int)$_POST['credits'];
            $status = $_POST['status'];

            if (empty($name) || empty($code)) {
                $error = 'Course name and code are required.';
            } elseif ($_POST['action'] === 'edit' && !empty($_POST['id'])) {
                $id = (int)$_POST['id'];
                $stmt = $conn->prepare("UPDATE courses SET name=?, code=?, description=?, teacher_id=?, subject_id=?, class_id=?, credits=?, status=? WHERE id=?");
                $stmt->bind_param("sssiiiisi", $name, $code, $description, $teacher_id, $subject_id, $class_id, $credits, $status, $id);
                if ($stmt->execute()) {
                    $message = 'Course updated successfully.';
                } else {
                    $error = 'Error updating course: ' . $conn->error;
                }
            } elseif ($_POST['action'] === 'add') {
                $stmt = $conn->prepare("INSERT INTO courses (name, code, description, teacher_id, subject_id, class_id, credits, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssiiiii", $name, $code, $description, $teacher_id, $subject_id, $class_id, $credits, $status);
                if ($stmt->execute()) {
                    $message = 'Course added successfully.';
                } else {
                    $error = 'Error adding course: ' . $conn->error;
                }
            }
        } elseif ($_POST['action'] === 'delete' && !empty($_POST['id'])) {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("DELETE FROM courses WHERE id=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $message = 'Course deleted successfully.';
            } else {
                $error = 'Error deleting course: ' . $conn->error;
            }
        }
    }
}

$courses = $conn->query("
    SELECT c.*, u.full_name AS teacher_name, s.name AS subject_name, cl.name AS class_name
    FROM courses c
    LEFT JOIN users u ON c.teacher_id = u.id
    LEFT JOIN subjects s ON c.subject_id = s.id
    LEFT JOIN classes cl ON c.class_id = cl.id
    ORDER BY c.created_at DESC
");

$teachers = $conn->query("SELECT id, full_name FROM users WHERE role='teacher' ORDER BY full_name");
$subjects = $conn->query("SELECT id, name FROM subjects ORDER BY name");
$classes = $conn->query("SELECT id, name FROM classes ORDER BY name");

if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM courses WHERE id=?");
    $stmt->bind_param("i", $_GET['edit']);
    $stmt->execute();
    $editCourse = $stmt->get_result()->fetch_assoc();
}
?>
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-white">Manage Courses</h1>
    </div>

    <?php if ($message): ?>
    <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-sm flex items-center gap-3">
        <svg class="w-5 h-5 text-emerald-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-300 text-sm flex items-center gap-3">
        <svg class="w-5 h-5 text-red-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <div class="bg-surface-900 rounded-2xl border border-white/5 p-5">
        <h2 class="text-lg font-semibold text-white mb-4"><?= $editCourse ? 'Edit Course' : 'Add New Course' ?></h2>
        <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <input type="hidden" name="action" value="<?= $editCourse ? 'edit' : 'add' ?>">
            <?php if ($editCourse): ?>
            <input type="hidden" name="id" value="<?= $editCourse['id'] ?>">
            <?php endif; ?>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Course Name *</label>
                <input type="text" name="name" required value="<?= htmlspecialchars($editCourse['name'] ?? '') ?>" class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white placeholder-surface-500 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Code *</label>
                <input type="text" name="code" required value="<?= htmlspecialchars($editCourse['code'] ?? '') ?>" class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white placeholder-surface-500 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Teacher</label>
                <select name="teacher_id" class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
                    <option value="">Select Teacher</option>
                    <?php while ($t = $teachers->fetch_assoc()): ?>
                    <option value="<?= $t['id'] ?>" <?= (isset($editCourse) && $editCourse['teacher_id'] == $t['id']) ? 'selected' : '' ?>><?= htmlspecialchars($t['full_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Subject</label>
                <select name="subject_id" class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
                    <option value="">Select Subject</option>
                    <?php while ($s = $subjects->fetch_assoc()): ?>
                    <option value="<?= $s['id'] ?>" <?= (isset($editCourse) && $editCourse['subject_id'] == $s['id']) ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Class</label>
                <select name="class_id" class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
                    <option value="">Select Class</option>
                    <?php while ($cl = $classes->fetch_assoc()): ?>
                    <option value="<?= $cl['id'] ?>" <?= (isset($editCourse) && $editCourse['class_id'] == $cl['id']) ? 'selected' : '' ?>><?= htmlspecialchars($cl['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Credits</label>
                <input type="number" name="credits" value="<?= htmlspecialchars($editCourse['credits'] ?? '0') ?>" class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white placeholder-surface-500 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Status</label>
                <select name="status" class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
                    <option value="active" <?= (!isset($editCourse) || $editCourse['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= (isset($editCourse) && $editCourse['status'] === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="flex items-end gap-3">
                <button type="submit" class="px-5 py-2.5 bg-primary-500 hover:bg-primary-400 text-surface-950 font-semibold rounded-xl transition-all text-sm shadow-lg shadow-primary-500/25">
                    <?= $editCourse ? 'Update Course' : 'Add Course' ?>
                </button>
                <?php if ($editCourse): ?>
                <a href="courses.php" class="px-5 py-2.5 bg-white/5 hover:bg-white/10 text-surface-300 font-medium rounded-xl transition-all text-sm border border-white/10">Cancel</a>
                <?php endif; ?>
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Description</label>
                <textarea name="description" rows="2" class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white placeholder-surface-500 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm"><?= htmlspecialchars($editCourse['description'] ?? '') ?></textarea>
            </div>
        </form>
    </div>

    <div class="bg-surface-900 rounded-2xl border border-white/5 p-5">
        <h2 class="text-lg font-semibold text-white mb-4">All Courses</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-surface-500 border-b border-white/5">
                        <th class="text-left py-3 font-medium">Code</th>
                        <th class="text-left py-3 font-medium">Name</th>
                        <th class="text-left py-3 font-medium">Teacher</th>
                        <th class="text-left py-3 font-medium">Subject</th>
                        <th class="text-left py-3 font-medium">Class</th>
                        <th class="text-left py-3 font-medium">Credits</th>
                        <th class="text-left py-3 font-medium">Status</th>
                        <th class="text-right py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($courses->num_rows === 0): ?>
                    <tr>
                        <td colspan="8" class="py-8 text-center text-surface-500">No courses found.</td>
                    </tr>
                    <?php endif; ?>
                    <?php while ($c = $courses->fetch_assoc()): ?>
                    <tr class="border-b border-white/5 hover:bg-white/5 transition-colors">
                        <td class="py-3 text-surface-400 font-mono text-xs"><?= htmlspecialchars($c['code']) ?></td>
                        <td class="py-3 text-white font-medium"><?= htmlspecialchars($c['name']) ?></td>
                        <td class="py-3 text-surface-300"><?= htmlspecialchars($c['teacher_name'] ?? '-') ?></td>
                        <td class="py-3 text-surface-300"><?= htmlspecialchars($c['subject_name'] ?? '-') ?></td>
                        <td class="py-3 text-surface-300"><?= htmlspecialchars($c['class_name'] ?? '-') ?></td>
                        <td class="py-3 text-surface-400"><?= $c['credits'] ?></td>
                        <td class="py-3">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-medium <?= $c['status'] === 'active' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-red-500/10 text-red-400' ?>"><?= $c['status'] ?></span>
                        </td>
                        <td class="py-3 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="?edit=<?= $c['id'] ?>" class="p-2 rounded-lg hover:bg-white/5 text-surface-400 hover:text-blue-400 transition-all" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125"/></svg>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this course?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                    <button type="submit" class="p-2 rounded-lg hover:bg-red-500/10 text-surface-400 hover:text-red-400 transition-all" title="Delete">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
