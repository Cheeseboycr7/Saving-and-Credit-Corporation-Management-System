<?php
// member_view.php - View member details
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

if (!isset($_GET['id'])) {
    redirect('members.php');
}

$member_id = sanitize($_GET['id']);

// Get member details
$sql = "SELECT * FROM members WHERE member_id = '$member_id'";
$result = mysqli_query($conn, $sql);
$member = mysqli_fetch_assoc($result);

if (!$member) {
    redirect('members.php');
}

// Get savings account
$savings_sql = "SELECT * FROM savings_accounts WHERE member_id = '$member_id'";
$savings_result = mysqli_query($conn, $savings_sql);
$savings_account = mysqli_fetch_assoc($savings_result);

// Get loan accounts if any
$loans_sql = "SELECT * FROM loans WHERE member_id = '$member_id' ORDER BY created_at DESC";
$loans_result = mysqli_query($conn, $loans_sql);
$loans = mysqli_fetch_all($loans_result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Member - SCC Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        <?php include 'style.css'; ?>.member-header {
            background: linear-gradient(135deg, var(--primary), #667eea);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .member-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .info-card h3 {
            margin-bottom: 15px;
            color: var(--primary);
            border-bottom: 2px solid var(--light);
            padding-bottom: 10px;
        }

        .info-row {
            display: flex;
            margin-bottom: 10px;
        }

        .info-label {
            font-weight: 600;
            width: 150px;
            color: var(--dark);
        }

        .info-value {
            flex: 1;
            color: var(--gray);
        }

        .back-button {
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="back-button">
            <a href="members.php" class="btn">
                <i class="fas fa-arrow-left"></i> Back to Members
            </a>
        </div>

        <div class="member-header">
            <h1><?php echo $member['full_name']; ?></h1>
            <p>Member ID: <?php echo $member['member_id']; ?></p>
            <span class="status status-<?php echo $member['status']; ?>">
                <?php echo ucfirst($member['status']); ?>
            </span>
        </div>

        <div class="member-info-grid">
            <div class="info-card">
                <h3>Personal Information</h3>
                <div class="info-row">
                    <div class="info-label">Full Name:</div>
                    <div class="info-value"><?php echo $member['full_name']; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Email:</div>
                    <div class="info-value"><?php echo $member['email']; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Phone:</div>
                    <div class="info-value"><?php echo $member['phone']; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Date of Birth:</div>
                    <div class="info-value"><?php echo date('M d, Y', strtotime($member['date_of_birth'])); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Join Date:</div>
                    <div class="info-value"><?php echo date('M d, Y', strtotime($member['join_date'])); ?></div>
                </div>
            </div>

            <div class="info-card">
                <h3>Address</h3>
                <p><?php echo nl2br($member['address']); ?></p>
            </div>

            <?php if ($savings_account): ?>
                <div class="info-card">
                    <h3>Savings Account</h3>
                    <div class="info-row">
                        <div class="info-label">Account Number:</div>
                        <div class="info-value"><?php echo $savings_account['account_number']; ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Balance:</div>
                        <div class="info-value">$<?php echo number_format($savings_account['balance'], 2); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Status:</div>
                        <div class="info-value"><?php echo ucfirst($savings_account['status']); ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($loans)): ?>
            <div class="section">
                <h2>Loan Accounts</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Loan ID</th>
                            <th>Amount</th>
                            <th>Interest Rate</th>
                            <th>Term</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($loans as $loan): ?>
                            <tr>
                                <td><?php echo $loan['loan_id']; ?></td>
                                <td>$<?php echo number_format($loan['amount'], 2); ?></td>
                                <td><?php echo $loan['interest_rate']; ?>%</td>
                                <td><?php echo $loan['term_months']; ?> months</td>
                                <td>
                                    <span class="status status-<?php echo $loan['status']; ?>">
                                        <?php echo ucfirst($loan['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="loan_view.php?id=<?php echo $loan['loan_id']; ?>" class="btn btn-small">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>