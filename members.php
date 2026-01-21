<?php
// members.php - Members management page
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

// Handle member addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_member'])) {
    $member_id = 'MEM' . date('Ymd') . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $date_of_birth = sanitize($_POST['date_of_birth']);
    $join_date = date('Y-m-d');

    $sql = "INSERT INTO members (member_id, full_name, email, phone, address, date_of_birth, join_date) 
            VALUES ('$member_id', '$full_name', '$email', '$phone', '$address', '$date_of_birth', '$join_date')";

    if (mysqli_query($conn, $sql)) {
        // Create a savings account for the new member
        $account_number = 'SAV' . date('Ymd') . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
        $savings_sql = "INSERT INTO savings_accounts (account_number, member_id) VALUES ('$account_number', '$member_id')";
        mysqli_query($conn, $savings_sql);

        $success = "Member added successfully! Member ID: $member_id";
    } else {
        $error = "Error adding member: " . mysqli_error($conn);
    }
}

// Handle member update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_member'])) {
    $member_id = sanitize($_POST['member_id']);
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $date_of_birth = sanitize($_POST['date_of_birth']);
    $status = sanitize($_POST['status']);

    $sql = "UPDATE members SET 
            full_name = '$full_name',
            email = '$email',
            phone = '$phone',
            address = '$address',
            date_of_birth = '$date_of_birth',
            status = '$status'
            WHERE member_id = '$member_id'";

    if (mysqli_query($conn, $sql)) {
        $success = "Member updated successfully!";
    } else {
        $error = "Error updating member: " . mysqli_error($conn);
    }
}

// Handle member search
$search = '';
$members = [];
if (isset($_GET['search'])) {
    $search = sanitize($_GET['search']);
    $sql = "SELECT * FROM members WHERE 
            member_id LIKE '%$search%' OR 
            full_name LIKE '%$search%' OR 
            email LIKE '%$search%' OR 
            phone LIKE '%$search%'";
} else {
    $sql = "SELECT * FROM members ORDER BY created_at DESC";
}

$result = mysqli_query($conn, $sql);
$members = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members - SCC Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Reuse styles from dashboard.php with additions */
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

        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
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

        .search-container {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-container input {
            flex: 1;
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1>Member Management</h1>
            <button onclick="openAddMemberModal()" class="btn">
                <i class="fas fa-user-plus"></i> Add New Member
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
                <h2 class="section-title">All Members</h2>
                <div class="search-container">
                    <form method="GET" action="">
                        <input type="text" name="search" placeholder="Search members..." value="<?php echo $search; ?>">
                        <button type="submit" class="btn btn-small">
                            <i class="fas fa-search"></i> Search
                        </button>
                        <?php if ($search): ?>
                            <a href="members.php" class="btn btn-small" style="background: var(--gray);">
                                Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Member ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Join Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $member): ?>
                        <tr>
                            <td><?php echo $member['member_id']; ?></td>
                            <td><?php echo $member['full_name']; ?></td>
                            <td><?php echo $member['email']; ?></td>
                            <td><?php echo $member['phone']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($member['join_date'])); ?></td>
                            <td>
                                <span class="status status-<?php echo $member['status']; ?>">
                                    <?php echo ucfirst($member['status']); ?>
                                </span>
                            </td>
                            <td class="action-buttons">
                                <a href="member_view.php?id=<?php echo $member['member_id']; ?>" class="btn btn-small">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <button onclick="openEditMemberModal('<?php echo $member['member_id']; ?>')" class="btn btn-small btn-edit">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Member Modal -->
    <div id="addMemberModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddMemberModal()">&times;</span>
            <h2>Add New Member</h2>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="text" name="phone" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Address *</label>
                    <textarea name="address" rows="3" required></textarea>
                </div>

                <div class="form-group">
                    <label>Date of Birth *</label>
                    <input type="date" name="date_of_birth" required>
                </div>

                <button type="submit" name="add_member" class="btn">
                    <i class="fas fa-save"></i> Save Member
                </button>
            </form>
        </div>
    </div>

    <!-- Edit Member Modal -->
    <div id="editMemberModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditMemberModal()">&times;</span>
            <h2>Edit Member</h2>

            <form method="POST" action="" id="editMemberForm">
                <input type="hidden" name="member_id" id="edit_member_id">

                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" id="edit_full_name" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" id="edit_email" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="text" name="phone" id="edit_phone" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Address *</label>
                    <textarea name="address" id="edit_address" rows="3" required></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Date of Birth *</label>
                        <input type="date" name="date_of_birth" id="edit_date_of_birth" required>
                    </div>
                    <div class="form-group">
                        <label>Status *</label>
                        <select name="status" id="edit_status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </div>

                <button type="submit" name="edit_member" class="btn">
                    <i class="fas fa-save"></i> Update Member
                </button>
            </form>
        </div>
    </div>

    <script>
        // Modal functions
        function openAddMemberModal() {
            document.getElementById('addMemberModal').style.display = 'block';
        }

        function closeAddMemberModal() {
            document.getElementById('addMemberModal').style.display = 'none';
        }

        function openEditMemberModal(memberId) {
            // Fetch member data via AJAX
            fetch('get_member.php?id=' + memberId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('edit_member_id').value = data.member.member_id;
                        document.getElementById('edit_full_name').value = data.member.full_name;
                        document.getElementById('edit_email').value = data.member.email;
                        document.getElementById('edit_phone').value = data.member.phone;
                        document.getElementById('edit_address').value = data.member.address;
                        document.getElementById('edit_date_of_birth').value = data.member.date_of_birth;
                        document.getElementById('edit_status').value = data.member.status;

                        document.getElementById('editMemberModal').style.display = 'block';
                    } else {
                        alert('Error loading member data');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading member data');
                });
        }

        function closeEditMemberModal() {
            document.getElementById('editMemberModal').style.display = 'none';
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            var addModal = document.getElementById('addMemberModal');
            var editModal = document.getElementById('editMemberModal');

            if (event.target == addModal) {
                addModal.style.display = 'none';
            }
            if (event.target == editModal) {
                editModal.style.display = 'none';
            }
        }
    </script>
</body>

</html>