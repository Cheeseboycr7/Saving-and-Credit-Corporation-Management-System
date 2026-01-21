<?php
// users.php - User Management (Admin only)
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

// Check if user is admin
if ($_SESSION['role'] != 'admin') {
    die("Access denied. Admin privileges required.");
}

// Handle add user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $username = sanitize($_POST['username']);
    $password = password_hash(sanitize($_POST['password']), PASSWORD_DEFAULT);
    $full_name = sanitize($_POST['full_name']);
    $role = sanitize($_POST['role']);

    $sql = "INSERT INTO users (username, password, full_name, role) 
            VALUES ('$username', '$password', '$full_name', '$role')";

    if (mysqli_query($conn, $sql)) {
        $success = "User added successfully!";
    } else {
        $error = "Error adding user: " . mysqli_error($conn);
    }
}

// Handle delete user
if (isset($_GET['delete'])) {
    $user_id = sanitize($_GET['delete']);

    // Don't allow deleting the current user or admin user
    if ($user_id != $_SESSION['user_id'] && $user_id != 1) {
        mysqli_query($conn, "DELETE FROM users WHERE id = $user_id");
        $success = "User deleted successfully!";
    } else {
        $error = "Cannot delete this user!";
    }
}

// Handle toggle user status
if (isset($_GET['toggle_status'])) {
    $user_id = sanitize($_GET['toggle_status']);

    // Don't allow deactivating self
    if ($user_id != $_SESSION['user_id']) {
        $current_status = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM users WHERE id = $user_id"))['status'];
        $new_status = $current_status == 'active' ? 'inactive' : 'active';
        mysqli_query($conn, "UPDATE users SET status = '$new_status' WHERE id = $user_id");
        $success = "User status updated!";
    } else {
        $error = "Cannot change your own status!";
    }
}

// Get all users
$users = mysqli_query($conn, "SELECT * FROM users ORDER BY role, full_name");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - SCC Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        <?php include 'style.css'; ?>.modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .close {
            float: right;
            font-size: 24px;
            cursor: pointer;
            color: var(--gray);
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .btn-edit {
            background: var(--warning);
        }

        .btn-edit:hover {
            background: #d97706;
        }

        .btn-delete {
            background: var(--danger);
        }

        .btn-delete:hover {
            background: #dc2626;
        }

        .btn-toggle {
            background: var(--secondary);
        }

        .btn-toggle:hover {
            background: #059669;
        }

        .user-role {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .role-admin {
            background: #fef3c7;
            color: #92400e;
        }

        .role-manager {
            background: #dbeafe;
            color: #1e40af;
        }

        .role-staff {
            background: #d1fae5;
            color: #065f46;
        }

        .password-strength {
            height: 5px;
            background: #e5e7eb;
            border-radius: 3px;
            margin-top: 5px;
            overflow: hidden;
        }

        .strength-weak {
            background: #ef4444;
            width: 25%;
        }

        .strength-medium {
            background: #f59e0b;
            width: 50%;
        }

        .strength-strong {
            background: #10b981;
            width: 100%;
        }

        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .last-login {
            font-size: 12px;
            color: var(--gray);
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1>User Management</h1>
            <button onclick="openAddUserModal()" class="btn">
                <i class="fas fa-user-plus"></i> Add New User
            </button>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="section">
            <div class="section-header">
                <h2 class="section-title">System Users</h2>
                <div>
                    <span class="status status-active">Administration Panel</span>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = mysqli_fetch_assoc($users)): ?>
                        <tr>
                            <td><?php echo $user['username']; ?></td>
                            <td><?php echo $user['full_name']; ?></td>
                            <td>
                                <span class="user-role role-<?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="status status-<?php echo $user['status']; ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['last_login']): ?>
                                    <?php echo date('M d, Y H:i', strtotime($user['last_login'])); ?>
                                <?php else: ?>
                                    <small>Never</small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td class="action-buttons">
                                <?php if ($user['id'] != $_SESSION['user_id'] && $user['id'] != 1): ?>
                                    <a href="?toggle_status=<?php echo $user['id']; ?>" class="btn btn-small btn-toggle" onclick="return confirm('Toggle user status?')">
                                        <i class="fas fa-power-off"></i>
                                    </a>
                                    <a href="?delete=<?php echo $user['id']; ?>" class="btn btn-small btn-delete" onclick="return confirm('Delete this user?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                    <span class="status status-active">Current User</span>
                                <?php endif; ?>
                                <?php if ($user['id'] == 1): ?>
                                    <span class="status status-active">System Admin</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddUserModal()">&times;</span>
            <h2>Add New System User</h2>

            <form method="POST" action="" id="addUserForm">
                <div class="form-row">
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" id="password" required onkeyup="checkPasswordStrength()">
                        <div class="password-strength">
                            <div id="passwordStrength" class="strength-weak"></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password *</label>
                        <input type="password" name="confirm_password" id="confirm_password" required onkeyup="checkPasswordMatch()">
                        <small id="passwordMatch" style="color: var(--danger); display: none;">Passwords don't match!</small>
                    </div>
                </div>

                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" required>
                        <option value="staff">Staff</option>
                        <option value="manager">Manager</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Initial Status</label>
                    <select name="status">
                        <option value="active" selected>Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <button type="submit" name="add_user" class="btn" id="submitBtn">
                    <i class="fas fa-save"></i> Add User
                </button>
            </form>
        </div>
    </div>

    <script>
        function openAddUserModal() {
            document.getElementById('addUserModal').style.display = 'block';
        }

        function closeAddUserModal() {
            document.getElementById('addUserModal').style.display = 'none';
        }

        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const strengthBar = document.getElementById('passwordStrength');

            let strength = 0;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;

            strengthBar.className = 'strength-weak';
            if (strength >= 3) strengthBar.className = 'strength-medium';
            if (strength >= 4) strengthBar.className = 'strength-strong';
        }

        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchMessage = document.getElementById('passwordMatch');
            const submitBtn = document.getElementById('submitBtn');

            if (confirmPassword && password !== confirmPassword) {
                matchMessage.style.display = 'block';
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
            } else {
                matchMessage.style.display = 'none';
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('addUserModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Initialize form validation
        document.getElementById('addUserForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }

            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }

            return true;
        });
    </script>
</body>

</html>