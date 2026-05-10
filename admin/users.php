<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
$pageTitle = 'Manage Users';
include __DIR__ . '/../includes/header.php';

$editUser = null;
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add' || $_POST['action'] === 'edit') {
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $full_name = trim($_POST['full_name']);
            $role = $_POST['role'];
            $status = $_POST['status'];
            $password = $_POST['password'];

            if (empty($username) || empty($email) || empty($full_name) || empty($role)) {
                $error = 'Please fill all required fields.';
            } elseif ($_POST['action'] === 'edit' && !empty($_POST['id'])) {
                $id = (int)$_POST['id'];
                if (!empty($password)) {
                    $stmt = $conn->prepare("UPDATE users SET username=?, email=?, full_name=?, role=?, status=?, password=MD5(?) WHERE id=?");
                    $stmt->bind_param("ssssssi", $username, $email, $full_name, $role, $status, $password, $id);
                } else {
                    $stmt = $conn->prepare("UPDATE users SET username=?, email=?, full_name=?, role=?, status=? WHERE id=?");
                    $stmt->bind_param("sssssi", $username, $email, $full_name, $role, $status, $id);
                }
                if ($stmt->execute()) {
                    $message = 'User updated successfully.';
                } else {
                    $error = 'Error updating user: ' . $conn->error;
                }
            } elseif ($_POST['action'] === 'add') {
                if (empty($password)) {
                    $error = 'Password is required for new users.';
                } else {
                    $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, role, status) VALUES (?, ?, MD5(?), ?, ?, ?)");
                    $stmt->bind_param("ssssss", $username, $email, $password, $full_name, $role, $status);
                    if ($stmt->execute()) {
                        $message = 'User added successfully.';
                    } else {
                        $error = 'Error adding user: ' . $conn->error;
                    }
                }
            }
        } elseif ($_POST['action'] === 'delete' && !empty($_POST['id'])) {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $message = 'User deleted successfully.';
            } else {
                $error = 'Error deleting user: ' . $conn->error;
            }
        } elseif ($_POST['action'] === 'toggle' && !empty($_POST['id'])) {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("UPDATE users SET status = IF(status='active', 'inactive', 'active') WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $message = 'User status toggled.';
        }
    }
}

$search = $_GET['search'] ?? '';
$roleFilter = $_GET['role'] ?? '';

$where = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where[] = "(username LIKE ? OR full_name LIKE ? OR email LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'sss';
}
if (!empty($roleFilter)) {
    $where[] = "role = ?";
    $params[] = $roleFilter;
    $types .= 's';
}

$sql = "SELECT * FROM users";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result();

if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
    $stmt->bind_param("i", $_GET['edit']);
    $stmt->execute();
    $editUser = $stmt->get_result()->fetch_assoc();
}
?>
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-white">Manage Users</h1>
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
        <h2 class="text-lg font-semibold text-white mb-4"><?= $editUser ? 'Edit User' : 'Add New User' ?></h2>
        <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <input type="hidden" name="action" value="<?= $editUser ? 'edit' : 'add' ?>">
            <?php if ($editUser): ?>
            <input type="hidden" name="id" value="<?= $editUser['id'] ?>">
            <?php endif; ?>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Username *</label>
                <input type="text" name="username" required value="<?= htmlspecialchars($editUser['username'] ?? '') ?>" class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white placeholder-surface-500 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Email *</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($editUser['email'] ?? '') ?>" class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white placeholder-surface-500 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Full Name *</label>
                <input type="text" name="full_name" required value="<?= htmlspecialchars($editUser['full_name'] ?? '') ?>" class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white placeholder-surface-500 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Password <?= $editUser ? '(leave blank to keep)' : '*' ?></label>
                <input type="password" name="password" <?= $editUser ? '' : 'required' ?> class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white placeholder-surface-500 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Role *</label>
                <select name="role" required class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
                    <option value="admin" <?= (isset($editUser) && $editUser['role'] === 'admin') ? 'selected' : '' ?>>Admin</option>
                    <option value="teacher" <?= (isset($editUser) && $editUser['role'] === 'teacher') ? 'selected' : '' ?>>Teacher</option>
                    <option value="student" <?= (isset($editUser) && $editUser['role'] === 'student') ? 'selected' : '' ?>>Student</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-surface-400 mb-1.5">Status *</label>
                <select name="status" required class="w-full px-3 py-2.5 bg-surface-950 border border-white/10 rounded-xl text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
                    <option value="active" <?= (!isset($editUser) || $editUser['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= (isset($editUser) && $editUser['status'] === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="flex items-end gap-3">
                <button type="submit" class="px-5 py-2.5 bg-primary-500 hover:bg-primary-400 text-surface-950 font-semibold rounded-xl transition-all text-sm shadow-lg shadow-primary-500/25">
                    <?= $editUser ? 'Update User' : 'Add User' ?>
                </button>
                <?php if ($editUser): ?>
                <a href="users.php" class="px-5 py-2.5 bg-white/5 hover:bg-white/10 text-surface-300 font-medium rounded-xl transition-all text-sm border border-white/10">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="bg-surface-900 rounded-2xl border border-white/5 p-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
            <h2 class="text-lg font-semibold text-white">All Users</h2>
            <form method="GET" class="flex gap-3">
                <input type="text" name="search" placeholder="Search by name or email..." value="<?= htmlspecialchars($search) ?>" class="px-3 py-2 bg-surface-950 border border-white/10 rounded-xl text-white placeholder-surface-500 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm w-48">
                <select name="role" class="px-3 py-2 bg-surface-950 border border-white/10 rounded-xl text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none transition-all text-sm">
                    <option value="">All Roles</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="teacher" <?= $roleFilter === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                    <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Student</option>
                </select>
                <button type="submit" class="px-4 py-2 bg-white/5 hover:bg-white/10 text-surface-300 font-medium rounded-xl transition-all text-sm border border-white/10">Filter</button>
                <a href="users.php" class="px-4 py-2 bg-white/5 hover:bg-white/10 text-surface-300 font-medium rounded-xl transition-all text-sm border border-white/10">Clear</a>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-surface-500 border-b border-white/5">
                        <th class="text-left py-3 font-medium">ID</th>
                        <th class="text-left py-3 font-medium">Username</th>
                        <th class="text-left py-3 font-medium">Full Name</th>
                        <th class="text-left py-3 font-medium">Email</th>
                        <th class="text-left py-3 font-medium">Role</th>
                        <th class="text-left py-3 font-medium">Status</th>
                        <th class="text-right py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users->num_rows === 0): ?>
                    <tr>
                        <td colspan="7" class="py-8 text-center text-surface-500">No users found.</td>
                    </tr>
                    <?php endif; ?>
                    <?php while ($u = $users->fetch_assoc()): ?>
                    <tr class="border-b border-white/5 hover:bg-white/5 transition-colors">
                        <td class="py-3 text-surface-400"><?= $u['id'] ?></td>
                        <td class="py-3 text-white font-medium"><?= htmlspecialchars($u['username']) ?></td>
                        <td class="py-3 text-surface-300"><?= htmlspecialchars($u['full_name']) ?></td>
                        <td class="py-3 text-surface-400"><?= htmlspecialchars($u['email']) ?></td>
                        <td class="py-3">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-medium capitalize <?= $u['role'] === 'admin' ? 'bg-primary-500/10 text-primary-400' : ($u['role'] === 'teacher' ? 'bg-blue-500/10 text-blue-400' : 'bg-amber-500/10 text-amber-400') ?>"><?= $u['role'] ?></span>
                        </td>
                        <td class="py-3">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-medium <?= $u['status'] === 'active' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-red-500/10 text-red-400' ?>"><?= $u['status'] ?></span>
                        </td>
                        <td class="py-3 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <form method="POST" class="inline">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="p-2 rounded-lg hover:bg-white/5 text-surface-400 hover:text-primary-400 transition-all" title="Toggle status">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                                    </button>
                                </form>
                                <a href="?edit=<?= $u['id'] ?>" class="p-2 rounded-lg hover:bg-white/5 text-surface-400 hover:text-blue-400 transition-all" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125"/></svg>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this user?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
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
