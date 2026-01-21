<?php
// reports.php - Comprehensive Reports and Analytics
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

// Default date range (last 30 days)
$start_date = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : date('Y-m-d');
$report_type = isset($_GET['report_type']) ? sanitize($_GET['report_type']) : 'financial_summary';

// Generate Financial Summary Report
if ($report_type == 'financial_summary') {
    $summary_sql = "SELECT 
        SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE 0 END) as total_deposits,
        SUM(CASE WHEN transaction_type = 'withdrawal' THEN amount ELSE 0 END) as total_withdrawals,
        SUM(CASE WHEN transaction_type = 'loan_disbursement' THEN amount ELSE 0 END) as total_disbursements,
        SUM(CASE WHEN transaction_type = 'loan_repayment' THEN amount ELSE 0 END) as total_repayments,
        COUNT(*) as total_transactions
        FROM transactions 
        WHERE DATE(transaction_date) BETWEEN '$start_date' AND '$end_date'";

    $summary_result = mysqli_query($conn, $summary_sql);
    $summary = mysqli_fetch_assoc($summary_result);

    // Get member statistics
    $member_sql = "SELECT 
        COUNT(*) as total_members,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_members,
        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_members
        FROM members";

    $member_result = mysqli_query($conn, $member_sql);
    $member_stats = mysqli_fetch_assoc($member_result);
}

// Generate Savings Report
if ($report_type == 'savings_report') {
    $savings_sql = "SELECT 
        sa.account_number,
        m.full_name,
        m.member_id,
        sa.account_type,
        sa.balance,
        sa.interest_rate,
        sa.last_updated
        FROM savings_accounts sa
        JOIN members m ON sa.member_id = m.member_id
        ORDER BY sa.balance DESC";

    $savings_result = mysqli_query($conn, $savings_sql);
    $savings_data = mysqli_fetch_all($savings_result, MYSQLI_ASSOC);

    // Savings summary
    $savings_summary_sql = "SELECT 
        COUNT(*) as total_accounts,
        SUM(balance) as total_balance,
        AVG(balance) as avg_balance,
        MAX(balance) as max_balance,
        MIN(balance) as min_balance
        FROM savings_accounts";

    $savings_summary_result = mysqli_query($conn, $savings_summary_sql);
    $savings_summary = mysqli_fetch_assoc($savings_summary_result);
}

// Generate Loans Report
if ($report_type == 'loans_report') {
    $loans_sql = "SELECT 
        l.*,
        m.full_name,
        m.phone,
        (SELECT SUM(amount) FROM loan_repayments WHERE loan_number = l.loan_number) as total_repaid,
        (l.loan_amount - (SELECT SUM(amount) FROM loan_repayments WHERE loan_number = l.loan_number)) as balance_remaining
        FROM loans l
        JOIN members m ON l.member_id = m.member_id
        ORDER BY l.created_at DESC";

    $loans_result = mysqli_query($conn, $loans_sql);
    $loans_data = mysqli_fetch_all($loans_result, MYSQLI_ASSOC);

    // Loans summary
    $loans_summary_sql = "SELECT 
        COUNT(*) as total_loans,
        SUM(loan_amount) as total_loan_amount,
        AVG(interest_rate) as avg_interest_rate,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_loans,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_loans,
        SUM(CASE WHEN status = 'defaulted' THEN 1 ELSE 0 END) as defaulted_loans
        FROM loans";

    $loans_summary_result = mysqli_query($conn, $loans_summary_sql);
    $loans_summary = mysqli_fetch_assoc($loans_summary_result);
}

// Generate Member Report
if ($report_type == 'member_report') {
    $members_sql = "SELECT 
        m.*,
        (SELECT COUNT(*) FROM loans WHERE member_id = m.member_id) as total_loans,
        (SELECT SUM(balance) FROM savings_accounts WHERE member_id = m.member_id) as total_savings,
        (SELECT COUNT(*) FROM transactions WHERE member_id = m.member_id) as total_transactions
        FROM members m
        ORDER BY m.join_date DESC";

    $members_result = mysqli_query($conn, $members_sql);
    $members_data = mysqli_fetch_all($members_result, MYSQLI_ASSOC);

    // Monthly member growth
    $growth_sql = "SELECT 
        DATE_FORMAT(join_date, '%Y-%m') as month,
        COUNT(*) as new_members
        FROM members
        WHERE join_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(join_date, '%Y-%m')
        ORDER BY month";

    $growth_result = mysqli_query($conn, $growth_sql);
    $growth_data = mysqli_fetch_all($growth_result, MYSQLI_ASSOC);
}

// Generate Transaction Report
if ($report_type == 'transaction_report') {
    $transactions_sql = "SELECT 
        t.*,
        m.full_name,
        m.member_id
        FROM transactions t
        JOIN members m ON t.member_id = m.member_id
        WHERE DATE(t.transaction_date) BETWEEN '$start_date' AND '$end_date'
        ORDER BY t.transaction_date DESC";

    $transactions_result = mysqli_query($conn, $transactions_sql);
    $transactions_data = mysqli_fetch_all($transactions_result, MYSQLI_ASSOC);

    // Transaction summary by type
    $type_summary_sql = "SELECT 
        transaction_type,
        COUNT(*) as count,
        SUM(amount) as total_amount
        FROM transactions
        WHERE DATE(transaction_date) BETWEEN '$start_date' AND '$end_date'
        GROUP BY transaction_type";

    $type_summary_result = mysqli_query($conn, $type_summary_sql);
    $type_summary_data = mysqli_fetch_all($type_summary_result, MYSQLI_ASSOC);
}

// Generate Performance Report
if ($report_type == 'performance_report') {
    // Top savers
    $top_savers_sql = "SELECT 
        m.full_name,
        m.member_id,
        sa.balance,
        sa.account_number
        FROM savings_accounts sa
        JOIN members m ON sa.member_id = m.member_id
        ORDER BY sa.balance DESC
        LIMIT 10";

    $top_savers_result = mysqli_query($conn, $top_savers_sql);
    $top_savers = mysqli_fetch_all($top_savers_result, MYSQLI_ASSOC);

    // Most active members
    $active_members_sql = "SELECT 
        m.full_name,
        m.member_id,
        COUNT(t.id) as transaction_count,
        SUM(t.amount) as total_transaction_amount
        FROM members m
        LEFT JOIN transactions t ON m.member_id = t.member_id
        WHERE DATE(t.transaction_date) BETWEEN '$start_date' AND '$end_date'
        GROUP BY m.member_id
        ORDER BY transaction_count DESC
        LIMIT 10";

    $active_members_result = mysqli_query($conn, $active_members_sql);
    $active_members = mysqli_fetch_all($active_members_result, MYSQLI_ASSOC);

    // Loan performance
    $loan_performance_sql = "SELECT 
        status,
        COUNT(*) as count,
        SUM(loan_amount) as total_amount,
        AVG(interest_rate) as avg_interest_rate
        FROM loans
        GROUP BY status";

    $loan_performance_result = mysqli_query($conn, $loan_performance_sql);
    $loan_performance = mysqli_fetch_all($loan_performance_result, MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - SCC Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        <?php include 'style.css'; ?>.report-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        .report-header {
            border-bottom: 2px solid var(--primary);
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .report-title {
            color: var(--dark);
            font-size: 24px;
            margin-bottom: 10px;
        }

        .report-subtitle {
            color: var(--gray);
            font-size: 14px;
        }

        .report-filters {
            background: var(--light);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        .stat-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
        }

        .stat-card h3 {
            font-size: 32px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .stat-card p {
            font-size: 14px;
            opacity: 0.9;
        }

        .chart-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            border: 1px solid var(--light-gray);
        }

        .chart-title {
            font-size: 18px;
            color: var(--dark);
            margin-bottom: 20px;
            font-weight: 600;
        }

        .table-container {
            overflow-x: auto;
            margin-bottom: 30px;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
        }

        .report-table th {
            background: var(--primary);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 500;
        }

        .report-table td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .report-table tr:hover {
            background: var(--light);
        }

        .report-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--light-gray);
        }

        .btn-print {
            background: var(--primary);
        }

        .btn-print:hover {
            background: var(--primary-dark);
        }

        .btn-export {
            background: var(--secondary);
        }

        .btn-export:hover {
            background: #059669;
        }

        .btn-download {
            background: var(--warning);
        }

        .btn-download:hover {
            background: #d97706;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-inactive {
            background: #f3f4f6;
            color: #6b7280;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-approved {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-completed {
            background: #dcfce7;
            color: #166534;
        }

        .status-defaulted {
            background: #fee2e2;
            color: #991b1b;
        }

        .amount-positive {
            color: var(--secondary);
            font-weight: 600;
        }

        .amount-negative {
            color: var(--danger);
            font-weight: 600;
        }

        .report-section {
            margin-bottom: 40px;
        }

        .section-title {
            font-size: 20px;
            color: var(--dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-gray);
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }

        .summary-card {
            background: var(--light);
            padding: 25px;
            border-radius: 10px;
            border-left: 4px solid var(--primary);
        }

        .summary-card h4 {
            color: var(--dark);
            margin-bottom: 15px;
            font-size: 18px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        .summary-label {
            color: var(--gray);
        }

        .summary-value {
            font-weight: 600;
            color: var(--dark);
        }

        @media print {

            .sidebar,
            .report-filters,
            .report-actions,
            .no-print {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 20px !important;
            }

            .report-container {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1>Reports & Analytics</h1>
            <div class="export-buttons">
                <button onclick="window.print()" class="btn btn-print">
                    <i class="fas fa-print"></i> Print Report
                </button>
            </div>
        </div>

        <!-- Report Filters -->
        <div class="report-filters">
            <form method="GET" action="" class="filter-form">
                <div class="filter-group">
                    <label>Report Type</label>
                    <select name="report_type" class="form-control" onchange="this.form.submit()">
                        <option value="financial_summary" <?php echo $report_type == 'financial_summary' ? 'selected' : ''; ?>>Financial Summary</option>
                        <option value="savings_report" <?php echo $report_type == 'savings_report' ? 'selected' : ''; ?>>Savings Report</option>
                        <option value="loans_report" <?php echo $report_type == 'loans_report' ? 'selected' : ''; ?>>Loans Report</option>
                        <option value="member_report" <?php echo $report_type == 'member_report' ? 'selected' : ''; ?>>Member Report</option>
                        <option value="transaction_report" <?php echo $report_type == 'transaction_report' ? 'selected' : ''; ?>>Transaction Report</option>
                        <option value="performance_report" <?php echo $report_type == 'performance_report' ? 'selected' : ''; ?>>Performance Report</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>" class="form-control">
                </div>

                <div class="filter-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>" class="form-control">
                </div>

                <div class="filter-group">
                    <button type="submit" class="btn">
                        <i class="fas fa-filter"></i> Generate Report
                    </button>
                    <a href="reports.php" class="btn" style="background: var(--gray); margin-top: 10px;">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Report Content -->
        <div class="report-container">
            <div class="report-header">
                <h1 class="report-title">
                    <?php
                    $report_titles = [
                        'financial_summary' => 'Financial Summary Report',
                        'savings_report' => 'Savings Accounts Report',
                        'loans_report' => 'Loans Portfolio Report',
                        'member_report' => 'Member Statistics Report',
                        'transaction_report' => 'Transaction History Report',
                        'performance_report' => 'Performance Analytics Report'
                    ];
                    echo $report_titles[$report_type];
                    ?>
                </h1>
                <p class="report-subtitle">
                    Generated on <?php echo date('F d, Y'); ?> |
                    Period: <?php echo date('M d, Y', strtotime($start_date)); ?> to <?php echo date('M d, Y', strtotime($end_date)); ?>
                </p>
            </div>

            <!-- Financial Summary Report -->
            <?php if ($report_type == 'financial_summary'): ?>
                <div class="stat-cards">
                    <div class="stat-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                        <h3>$<?php echo number_format($summary['total_deposits'] ?? 0, 2); ?></h3>
                        <p>Total Deposits</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <h3>$<?php echo number_format($summary['total_withdrawals'] ?? 0, 2); ?></h3>
                        <p>Total Withdrawals</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);">
                        <h3>$<?php echo number_format($summary['total_disbursements'] ?? 0, 2); ?></h3>
                        <p>Loan Disbursements</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                        <h3>$<?php echo number_format($summary['total_repayments'] ?? 0, 2); ?></h3>
                        <p>Loan Repayments</p>
                    </div>
                </div>

                <div class="summary-grid">
                    <div class="summary-card">
                        <h4>Transaction Summary</h4>
                        <div class="summary-item">
                            <span class="summary-label">Total Transactions</span>
                            <span class="summary-value"><?php echo number_format($summary['total_transactions'] ?? 0); ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Net Savings Flow</span>
                            <span class="summary-value amount-positive">
                                $<?php echo number_format(($summary['total_deposits'] ?? 0) - ($summary['total_withdrawals'] ?? 0), 2); ?>
                            </span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Net Loan Flow</span>
                            <span class="summary-value amount-negative">
                                $<?php echo number_format(($summary['total_disbursements'] ?? 0) - ($summary['total_repayments'] ?? 0), 2); ?>
                            </span>
                        </div>
                    </div>

                    <div class="summary-card">
                        <h4>Member Statistics</h4>
                        <div class="summary-item">
                            <span class="summary-label">Total Members</span>
                            <span class="summary-value"><?php echo number_format($member_stats['total_members'] ?? 0); ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Active Members</span>
                            <span class="summary-value"><?php echo number_format($member_stats['active_members'] ?? 0); ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Inactive Members</span>
                            <span class="summary-value"><?php echo number_format($member_stats['inactive_members'] ?? 0); ?></span>
                        </div>
                    </div>
                </div>

                <div class="chart-container">
                    <h3 class="chart-title">Financial Activity Chart</h3>
                    <canvas id="financialChart" height="100"></canvas>
                </div>
            <?php endif; ?>

            <!-- Savings Report -->
            <?php if ($report_type == 'savings_report'): ?>
                <div class="stat-cards">
                    <div class="stat-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                        <h3>$<?php echo number_format($savings_summary['total_balance'] ?? 0, 2); ?></h3>
                        <p>Total Savings Balance</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);">
                        <h3><?php echo number_format($savings_summary['total_accounts'] ?? 0); ?></h3>
                        <p>Total Accounts</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                        <h3>$<?php echo number_format($savings_summary['avg_balance'] ?? 0, 2); ?></h3>
                        <p>Average Balance</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <h3>$<?php echo number_format($savings_summary['max_balance'] ?? 0, 2); ?></h3>
                        <p>Maximum Balance</p>
                    </div>
                </div>

                <div class="section-title">Savings Accounts Details</div>
                <div class="table-container">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Account No.</th>
                                <th>Member Name</th>
                                <th>Member ID</th>
                                <th>Account Type</th>
                                <th>Balance</th>
                                <th>Interest Rate</th>
                                <th>Last Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($savings_data as $account): ?>
                                <tr>
                                    <td><?php echo $account['account_number']; ?></td>
                                    <td><?php echo $account['full_name']; ?></td>
                                    <td><?php echo $account['member_id']; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $account['account_type']; ?>">
                                            <?php echo ucfirst($account['account_type']); ?>
                                        </span>
                                    </td>
                                    <td class="amount-positive">$<?php echo number_format($account['balance'], 2); ?></td>
                                    <td><?php echo $account['interest_rate']; ?>%</td>
                                    <td><?php echo date('M d, Y', strtotime($account['last_updated'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Loans Report -->
            <?php if ($report_type == 'loans_report'): ?>
                <div class="stat-cards">
                    <div class="stat-card" style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);">
                        <h3>$<?php echo number_format($loans_summary['total_loan_amount'] ?? 0, 2); ?></h3>
                        <p>Total Loan Portfolio</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                        <h3><?php echo number_format($loans_summary['total_loans'] ?? 0); ?></h3>
                        <p>Total Loans</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                        <h3><?php echo number_format($loans_summary['active_loans'] ?? 0); ?></h3>
                        <p>Active Loans</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <h3><?php echo number_format($loans_summary['avg_interest_rate'] ?? 0, 2); ?>%</h3>
                        <p>Avg Interest Rate</p>
                    </div>
                </div>

                <div class="summary-grid">
                    <div class="summary-card">
                        <h4>Loan Status Summary</h4>
                        <div class="summary-item">
                            <span class="summary-label">Active Loans</span>
                            <span class="summary-value"><?php echo number_format($loans_summary['active_loans'] ?? 0); ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Completed Loans</span>
                            <span class="summary-value"><?php echo number_format($loans_summary['completed_loans'] ?? 0); ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Defaulted Loans</span>
                            <span class="summary-value"><?php echo number_format($loans_summary['defaulted_loans'] ?? 0); ?></span>
                        </div>
                    </div>
                </div>

                <div class="section-title">Loans Portfolio Details</div>
                <div class="table-container">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Loan No.</th>
                                <th>Member Name</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Interest Rate</th>
                                <th>Term</th>
                                <th>Total Repaid</th>
                                <th>Balance</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loans_data as $loan): ?>
                                <tr>
                                    <td><?php echo $loan['loan_number']; ?></td>
                                    <td><?php echo $loan['full_name']; ?></td>
                                    <td>$<?php echo number_format($loan['loan_amount'], 2); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $loan['status']; ?>">
                                            <?php echo ucfirst($loan['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $loan['interest_rate']; ?>%</td>
                                    <td><?php echo $loan['term_months']; ?> months</td>
                                    <td class="amount-positive">$<?php echo number_format($loan['total_repaid'] ?? 0, 2); ?></td>
                                    <td class="amount-negative">$<?php echo number_format($loan['balance_remaining'] ?? $loan['loan_amount'], 2); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($loan['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Member Report -->
            <?php if ($report_type == 'member_report'): ?>
                <div class="stat-cards">
                    <div class="stat-card" style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);">
                        <h3><?php echo count($members_data); ?></h3>
                        <p>Total Members</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                        <?php
                        $active_count = array_reduce($members_data, function ($carry, $item) {
                            return $carry + ($item['status'] == 'active' ? 1 : 0);
                        }, 0);
                        ?>
                        <h3><?php echo $active_count; ?></h3>
                        <p>Active Members</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                        <?php
                        $total_savings = array_reduce($members_data, function ($carry, $item) {
                            return $carry + ($item['total_savings'] ?? 0);
                        }, 0);
                        ?>
                        <h3>$<?php echo number_format($total_savings, 2); ?></h3>
                        <p>Total Member Savings</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <?php
                        $total_loans = array_reduce($members_data, function ($carry, $item) {
                            return $carry + ($item['total_loans'] ?? 0);
                        }, 0);
                        ?>
                        <h3><?php echo $total_loans; ?></h3>
                        <p>Total Member Loans</p>
                    </div>
                </div>

                <div class="chart-container">
                    <h3 class="chart-title">Monthly Member Growth</h3>
                    <canvas id="memberGrowthChart" height="100"></canvas>
                </div>

                <div class="section-title">Member Details</div>
                <div class="table-container">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Member ID</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Join Date</th>
                                <th>Total Loans</th>
                                <th>Total Savings</th>
                                <th>Transactions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($members_data as $member): ?>
                                <tr>
                                    <td><?php echo $member['member_id']; ?></td>
                                    <td><?php echo $member['full_name']; ?></td>
                                    <td><?php echo $member['email']; ?></td>
                                    <td><?php echo $member['phone']; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $member['status']; ?>">
                                            <?php echo ucfirst($member['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($member['join_date'])); ?></td>
                                    <td><?php echo $member['total_loans']; ?></td>
                                    <td>$<?php echo number_format($member['total_savings'] ?? 0, 2); ?></td>
                                    <td><?php echo $member['total_transactions']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Transaction Report -->
            <?php if ($report_type == 'transaction_report'): ?>
                <div class="stat-cards">
                    <div class="stat-card" style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);">
                        <h3><?php echo count($transactions_data); ?></h3>
                        <p>Total Transactions</p>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                        <?php
                        $total_amount = array_reduce($transactions_data, function ($carry, $item) {
                            return $carry + $item['amount'];
                        }, 0);
                        ?>
                        <h3>$<?php echo number_format($total_amount, 2); ?></h3>
                        <p>Total Amount</p>
                    </div>
                </div>

                <div class="summary-grid">
                    <?php foreach ($type_summary_data as $type): ?>
                        <div class="summary-card">
                            <h4><?php echo ucfirst($type['transaction_type']); ?> Summary</h4>
                            <div class="summary-item">
                                <span class="summary-label">Count</span>
                                <span class="summary-value"><?php echo number_format($type['count']); ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Total Amount</span>
                                <span class="summary-value">
                                    $<?php echo number_format($type['total_amount'], 2); ?>
                                </span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Average Amount</span>
                                <span class="summary-value">
                                    $<?php echo number_format($type['total_amount'] / $type['count'], 2); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="section-title">Transaction Details</div>
                <div class="table-container">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Date</th>
                                <th>Member</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Balance After</th>
                                <th>Description</th>
                                <th>Account</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions_data as $transaction): ?>
                                <tr>
                                    <td><?php echo $transaction['transaction_id']; ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($transaction['transaction_date'])); ?></td>
                                    <td><?php echo $transaction['full_name']; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $transaction['transaction_type']; ?>">
                                            <?php echo ucfirst($transaction['transaction_type']); ?>
                                        </span>
                                    </td>
                                    <td class="<?php echo in_array($transaction['transaction_type'], ['deposit', 'loan_repayment']) ? 'amount-positive' : 'amount-negative'; ?>">
                                        $<?php echo number_format($transaction['amount'], 2); ?>
                                    </td>
                                    <td>
                                        <?php if ($transaction['balance_after']): ?>
                                            $<?php echo number_format($transaction['balance_after'], 2); ?>
                                        <?php else: ?>
                                            N/A
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $transaction['description']; ?></td>
                                    <td><?php echo $transaction['account_number'] ?: 'N/A'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Performance Report -->
            <?php if ($report_type == 'performance_report'): ?>
                <div class="section-title">Top 10 Savers</div>
                <div class="table-container">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Member Name</th>
                                <th>Member ID</th>
                                <th>Account No.</th>
                                <th>Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_savers as $index => $saver): ?>
                                <tr>
                                    <td>#<?php echo $index + 1; ?></td>
                                    <td><?php echo $saver['full_name']; ?></td>
                                    <td><?php echo $saver['member_id']; ?></td>
                                    <td><?php echo $saver['account_number']; ?></td>
                                    <td class="amount-positive">$<?php echo number_format($saver['balance'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="section-title">Most Active Members</div>
                <div class="table-container">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Member Name</th>
                                <th>Member ID</th>
                                <th>Transaction Count</th>
                                <th>Total Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($active_members as $index => $member): ?>
                                <tr>
                                    <td>#<?php echo $index + 1; ?></td>
                                    <td><?php echo $member['full_name']; ?></td>
                                    <td><?php echo $member['member_id']; ?></td>
                                    <td><?php echo $member['transaction_count']; ?></td>
                                    <td class="amount-positive">$<?php echo number_format($member['total_transaction_amount'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="section-title">Loan Performance by Status</div>
                <div class="table-container">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Count</th>
                                <th>Total Amount</th>
                                <th>Avg Interest Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loan_performance as $performance): ?>
                                <tr>
                                    <td>
                                        <span class="status-badge status-<?php echo $performance['status']; ?>">
                                            <?php echo ucfirst($performance['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo number_format($performance['count']); ?></td>
                                    <td class="amount-positive">$<?php echo number_format($performance['total_amount'], 2); ?></td>
                                    <td><?php echo number_format($performance['avg_interest_rate'], 2); ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="report-actions no-print">
                <button onclick="window.print()" class="btn btn-print">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <button onclick="exportToPDF()" class="btn btn-export">
                    <i class="fas fa-file-pdf"></i> Export as PDF
                </button>
                <button onclick="exportToExcel()" class="btn btn-download">
                    <i class="fas fa-file-excel"></i> Export as Excel
                </button>
            </div>
        </div>
    </div>

    <script>
        // Initialize charts based on report type
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($report_type == 'financial_summary'): ?>
                // Financial Chart
                const financialCtx = document.getElementById('financialChart').getContext('2d');
                new Chart(financialCtx, {
                    type: 'bar',
                    data: {
                        labels: ['Deposits', 'Withdrawals', 'Disbursements', 'Repayments'],
                        datasets: [{
                            label: 'Amount ($)',
                            data: [
                                <?php echo $summary['total_deposits'] ?? 0; ?>,
                                <?php echo $summary['total_withdrawals'] ?? 0; ?>,
                                <?php echo $summary['total_disbursements'] ?? 0; ?>,
                                <?php echo $summary['total_repayments'] ?? 0; ?>
                            ],
                            backgroundColor: [
                                '#10b981',
                                '#f59e0b',
                                '#4f46e5',
                                '#8b5cf6'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return '$' + value.toLocaleString();
                                    }
                                }
                            }
                        }
                    }
                });
            <?php endif; ?>

            <?php if ($report_type == 'member_report'): ?>
                // Member Growth Chart
                const memberCtx = document.getElementById('memberGrowthChart').getContext('2d');
                const months = [];
                const newMembers = [];

                <?php foreach ($growth_data as $data): ?>
                    months.push('<?php echo date("M Y", strtotime($data["month"] . "-01")); ?>');
                    newMembers.push(<?php echo $data['new_members']; ?>);
                <?php endforeach; ?>

                new Chart(memberCtx, {
                    type: 'line',
                    data: {
                        labels: months,
                        datasets: [{
                            label: 'New Members',
                            data: newMembers,
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79, 70, 229, 0.1)',
                            tension: 0.3,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'top',
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        }
                    }
                });
            <?php endif; ?>
        });

        function exportToPDF() {
            alert('PDF export functionality would be implemented here.\nThis would generate a PDF version of the current report.');
        }

        function exportToExcel() {
            alert('Excel export functionality would be implemented here.\nThis would generate an Excel file with the report data.');
        }
    </script>
</body>

</html>