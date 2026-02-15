<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';
requireRole('admin');
$session = getSession();

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_status'])) {
        $userId = $_POST['user_id'];
        $newStatus = $_POST['new_status'];
        updateCSVRow(USERS_CSV, 'user_id', $userId, ['status' => $newStatus]);
        $msg = 'User ' . ($newStatus === 'active' ? 'unblocked' : 'blocked') . ' successfully!';
        $msgType = 'success';
    } elseif (isset($_POST['add_user'])) {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $role = $_POST['role'] ?? '';
        $mobile = trim($_POST['mobile'] ?? '');

        if (empty($username) || empty($password) || empty($name) || empty($role)) {
            $msg = 'Please fill in all required fields.';
            $msgType = 'danger';
        } else {
            $users = readCSV(USERS_CSV);
            $exists = false;
            foreach ($users as $u) {
                if ($u['username'] === $username) { $exists = true; break; }
            }
            if ($exists) {
                $msg = 'Username already exists!';
                $msgType = 'danger';
            } else {
                $nextId = getNextId(USERS_CSV, 'user_id');
                appendCSV(USERS_CSV, [
                    'user_id' => $nextId,
                    'username' => $username,
                    'password_hash' => $password,
                    'role' => $role,
                    'name' => $name,
                    'mobile' => $mobile,
                    'status' => 'active'
                ]);
                $msg = 'User "' . htmlspecialchars($name) . '" added successfully!';
                $msgType = 'success';
            }
        }
    } elseif (isset($_POST['delete_user'])) {
        $userId = $_POST['user_id'];
        if ($userId != $session['user_id']) {
            deleteCSVRow(USERS_CSV, 'user_id', $userId);
            $msg = 'User deleted successfully!';
            $msgType = 'success';
        } else {
            $msg = 'You cannot delete your own account!';
            $msgType = 'danger';
        }
    }
}

$users = readCSV(USERS_CSV);
$roleFilter = $_GET['role'] ?? 'all';
if ($roleFilter !== 'all') {
    $users = array_filter($users, fn($u) => $u['role'] === $roleFilter);
}

$pageTitle = 'User Management';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h4 class="fw-bold mb-0"><i class="bi bi-people"></i> User Management</h4>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-person-plus"></i> Add User
        </button>
    </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?php echo $msgType; ?> alert-dismissible fade show">
    <i class="bi bi-<?php echo $msgType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i> <?php echo $msg; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="mb-3">
    <div class="btn-group" role="group">
        <a href="<?php echo tokenUrl('/admin/users.php?role=all'); ?>" class="btn btn-<?php echo $roleFilter === 'all' ? 'success' : 'outline-success'; ?>">All</a>
        <a href="<?php echo tokenUrl('/admin/users.php?role=admin'); ?>" class="btn btn-<?php echo $roleFilter === 'admin' ? 'success' : 'outline-success'; ?>">Admin</a>
        <a href="<?php echo tokenUrl('/admin/users.php?role=employee'); ?>" class="btn btn-<?php echo $roleFilter === 'employee' ? 'success' : 'outline-success'; ?>">Employees</a>
        <a href="<?php echo tokenUrl('/admin/users.php?role=dispatcher'); ?>" class="btn btn-<?php echo $roleFilter === 'dispatcher' ? 'success' : 'outline-success'; ?>">Dispatchers</a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>ID</th><th>Username</th><th>Name</th><th>Role</th><th>Mobile</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr class="<?php echo $user['status'] === 'blocked' ? 'table-danger' : ''; ?>">
                        <td>#<?php echo $user['user_id']; ?></td>
                        <td><code><?php echo htmlspecialchars($user['username']); ?></code></td>
                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                        <td><span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'dispatcher' ? 'primary' : 'success'); ?>"><?php echo ucfirst($user['role']); ?></span></td>
                        <td><?php echo htmlspecialchars($user['mobile']); ?></td>
                        <td>
                            <?php if ($user['status'] === 'active'): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-danger">Blocked</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($user['user_id'] != $session['user_id']): ?>
                            <form method="POST" style="display:inline">
                                <?php echo tokenInput(); ?>
                                <input type="hidden" name="toggle_status" value="1">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <input type="hidden" name="new_status" value="<?php echo $user['status'] === 'active' ? 'blocked' : 'active'; ?>">
                                <?php if ($user['status'] === 'active'): ?>
                                <button type="submit" class="btn btn-sm btn-warning" title="Block"><i class="bi bi-slash-circle"></i> Block</button>
                                <?php else: ?>
                                <button type="submit" class="btn btn-sm btn-success" title="Unblock"><i class="bi bi-check-circle"></i> Unblock</button>
                                <?php endif; ?>
                            </form>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this user permanently?');">
                                <?php echo tokenInput(); ?>
                                <input type="hidden" name="delete_user" value="1">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                            <?php else: ?>
                            <span class="text-muted">You</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo tokenInput(); ?>
                <input type="hidden" name="add_user" value="1">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-person-plus"></i> Add New User</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Full Name *</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Username *</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password *</label>
                        <input type="text" class="form-control" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Role *</label>
                        <select class="form-select" name="role" required>
                            <option value="">-- Select Role --</option>
                            <option value="employee">Employee</option>
                            <option value="dispatcher">Dispatcher</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mobile Number</label>
                        <input type="tel" class="form-control" name="mobile">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-person-plus"></i> Add User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
