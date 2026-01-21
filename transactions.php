<?php
// transactions.php - Transactions Management
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

// Handle date filtering
$start_date = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : date('Y-m-d');
$type_filter = isset($_GET['type']) ? sanitize($_GET['type']) : 'all';

// Build query
$where_clause = "WHERE t.transaction_date BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'";
if ($type_filter != 'all') {
    $where_clause .= " AND t.transaction_type = '$type_filter'";
}

// Get transactions
$transactions = mysqli_query($conn, "SELECT t.*, m.full_name, m.member_id 
                                   FROM transactions t 
                                   JOIN members m ON t.member_id = m.member_id
                                   $where_clause
                                   ORDER BY t.transaction_date DESC");

// Get summary statistics
$summary_sql = "SELECT 
    SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE 0 END) as total_deposits,
    SUM(CASE WHEN transaction_type = 'withdrawal' THEN amount ELSE 0 END) as total_withdrawals,
    SUM(CASE WHEN transaction_type = 'loan_disbursement' THEN amount ELSE 0 END) as total_disbursements,
    SUM(CASE WHEN transaction_type = 'loan_repayment' THEN amount ELSE 0 END) as total_repayments,
    COUNT(*) as total_transactions
    FROM transactions
    WHERE transaction_date BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'";
$summary = mysqli_fetch_assoc(mysqli_query($conn, $summary_sql));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - SCC Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        <?php include 'style.css'; ?>.filters {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        }

        .filter-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            text-align: center;
        }

        .summary-card h3 {
            font-size: 24px;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .summary-card.deposit h3 {
            color: var(--secondary);
        }

        .summary-card.withdrawal h3 {
            color: var(--warning);
        }

        .summary-card.disbursement h3 {
            color: var(--primary);
        }

        .summary-card.repayment h3 {
            color: #10b981;
        }

        .summary-card.total h3 {
            color: var(--dark);
        }

        .summary-card p {
            color: var(--gray);
            font-size: 14px;
        }

        .export-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-export {
            background: var(--gray);
        }

        .btn-export:hover {
            background: #4b5563;
        }

        .btn-print {
            background: var(--primary);
        }

        .btn-print:hover {
            background: var(--primary-dark);
        }

        .transaction-details {
            background: #f8fafc;
            padding: 10px;
            border-radius: 5px;
            margin-top: 5px;
            font-size: 12px;
            color: var(--gray);
        }

        .transaction-id {
            font-family: monospace;
            background: #f1f5f9;
            padding: 2px 6px;
            border-radius: 3px;
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1>Transactions Management</h1>
            <div class="export-buttons">
                <button onclick="printTransactions()" class="btn btn-print">
                    <i class="fas fa-print"></i> Print
                </button>
                <button onclick="exportToCSV()" class="btn btn-export">
                    <i class="fas fa-file-export"></i> Export CSV
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters">
            <form method="GET" action="" class="filter-form">
                <div class="filter-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>" class="form-control">
                </div>

                <div class="filter-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>" class="form-control">
                </div>

                <div class="filter-group">
                    <label>Transaction Type</label>
                    <select name="type" class="form-control">
                        <option value="all" <?php echo $type_filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="deposit" <?php echo $type_filter == 'deposit' ? 'selected' : ''; ?>>Deposits</option>
                        <option value="withdrawal" <?php echo $type_filter == 'withdrawal' ? 'selected' : ''; ?>>Withdrawals</option>
                        <option value="loan_disbursement" <?php echo $type_filter == 'loan_disbursement' ? 'selected' : ''; ?>>Loan Disbursements</option>
                        <option value="loan_repayment" <?php echo $type_filter == 'loan_repayment' ? 'selected' : ''; ?>>Loan Repayments</option>
                    </select>
                </div>

                <div class="filter-group">
                    <button type="submit" class="btn">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="transactions.php" class="btn" style="background: var(--gray);">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Summary Statistics -->
        <div class="summary-cards">
            <div class="summary-card deposit">
                <h3>$<?php echo number_format($summary['total_deposits'] ?? 0, 2); ?></h3>
                <p>Total Deposits</p>
            </div>
            <div class="summary-card withdrawal">
                <h3>$<?php echo number_format($summary['total_withdrawals'] ?? 0, 2); ?></h3>
                <p>Total Withdrawals</p>
            </div>
            <div class="summary-card disbursement">
                <h3>$<?php echo number_format($summary['total_disbursements'] ?? 0, 2); ?></h3>
                <p>Loan Disbursements</p>
            </div>
            <div class="summary-card repayment">
                <h3>$<?php echo number_format($summary['total_repayments'] ?? 0, 2); ?></h3>
                <p>Loan Repayments</p>
            </div>
            <div class="summary-card total">
                <h3><?php echo number_format($summary['total_transactions'] ?? 0); ?></h3>
                <p>Total Transactions</p>
            </div>
        </div>

        <!-- Transactions List -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">
                    Transactions from <?php echo date('F d, Y', strtotime($start_date)); ?> to <?php echo date('F d, Y', strtotime($end_date)); ?>
                </h2>
                <div>
                    <span class="status status-active"><?php echo ucfirst($type_filter); ?> Transactions</span>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Transaction ID</th>
                        <th>Date & Time</th>
                        <th>Member</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Balance After</th>
                        <th>Description</th>
                        <th>Account</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($transaction = mysqli_fetch_assoc($transactions)): ?>
                        <tr>
                            <td>
                                <span class="transaction-id"><?php echo $transaction['transaction_id']; ?></span>
                            </td>
                            <td>
                                <?php echo date('M d, Y', strtotime($transaction['transaction_date'])); ?><br>
                                <small><?php echo date('H:i', strtotime($transaction['transaction_date'])); ?></small>
                            </td>
                            <td>
                                <?php echo $transaction['full_name']; ?><br>
                                <small><?php echo $transaction['member_id']; ?></small>
                            </td>
                            <td>
                                <span class="status status-<?php echo $transaction['transaction_type']; ?>">
                                    <?php echo ucfirst($transaction['transaction_type']); ?>
                                </span>
                            </td>
                            <td class="balance <?php echo in_array($transaction['transaction_type'], ['deposit', 'loan_repayment']) ? 'balance-positive' : ''; ?>">
                                $<?php echo number_format($transaction['amount'], 2); ?>
                            </td>
                            <td>
                                <?php if ($transaction['balance_after']): ?>
                                    $<?php echo number_format($transaction['balance_after'], 2); ?>
                                <?php else: ?>
                                    <small>N/A</small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $transaction['description']; ?></td>
                            <td>
                                <?php echo $transaction['account_number'] ?: '<small>N/A</small>'; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function printTransactions() {
            window.print();
        }

        function exportToCSV() {
            // In a complete system, this would generate and download a CSV file
            alert('CSV export functionality would be implemented here.\nThis would generate a file with all filtered transactions.');
        }
    </script>
</body>

</html>