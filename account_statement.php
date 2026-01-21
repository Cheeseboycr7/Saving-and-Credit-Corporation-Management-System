<?php
// account_statement.php - Account Statement and Transaction History
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

if (!isset($_GET['account'])) {
    redirect('savings.php');
}

$account_number = sanitize($_GET['account']);

// Get account details with member information
$account_sql = "SELECT sa.*, m.full_name, m.email, m.phone, m.member_id
                FROM savings_accounts sa 
                JOIN members m ON sa.member_id = m.member_id
                WHERE sa.account_number = '$account_number'";
$account_result = mysqli_query($conn, $account_sql);
$account = mysqli_fetch_assoc($account_result);

if (!$account) {
    redirect('savings.php');
}

// Get transactions for this account
$transactions_sql = "SELECT * FROM transactions 
                    WHERE account_number = '$account_number' 
                    ORDER BY transaction_date DESC";
$transactions_result = mysqli_query($conn, $transactions_sql);
$transactions = mysqli_fetch_all($transactions_result, MYSQLI_ASSOC);

// Calculate statistics
$total_deposits = 0;
$total_withdrawals = 0;
$transaction_count = count($transactions);

foreach ($transactions as $transaction) {
    if ($transaction['transaction_type'] == 'deposit') {
        $total_deposits += $transaction['amount'];
    } elseif ($transaction['transaction_type'] == 'withdrawal') {
        $total_withdrawals += $transaction['amount'];
    }
}

// Handle date filtering
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Filter transactions by date if requested
if (isset($_GET['filter'])) {
    $start_date = sanitize($_GET['start_date']);
    $end_date = sanitize($_GET['end_date']);

    $filtered_sql = "SELECT * FROM transactions 
                    WHERE account_number = '$account_number' 
                    AND DATE(transaction_date) BETWEEN '$start_date' AND '$end_date'
                    ORDER BY transaction_date DESC";
    $transactions_result = mysqli_query($conn, $filtered_sql);
    $transactions = mysqli_fetch_all($transactions_result, MYSQLI_ASSOC);
}

// Handle statement download
if (isset($_GET['download'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="account_statement_' . $account_number . '_' . date('Ymd') . '.csv"');

    $output = fopen('php://output', 'w');

    // Add headers
    fputcsv($output, ['Transaction ID', 'Date', 'Type', 'Description', 'Amount', 'Balance After']);

    // Add data
    foreach ($transactions as $transaction) {
        fputcsv($output, [
            $transaction['transaction_id'],
            $transaction['transaction_date'],
            $transaction['transaction_type'],
            $transaction['description'],
            $transaction['amount'],
            $transaction['balance_after']
        ]);
    }

    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Statement - SCC Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        <?php include 'style.css'; ?>.statement-header {
            background: linear-gradient(135deg, var(--secondary), #10b981);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .account-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .info-card h3 {
            margin-bottom: 10px;
            color: var(--dark);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .info-value {
            font-size: 24px;
            font-weight: 600;
            color: var(--primary);
        }

        .info-value.balance {
            color: var(--secondary);
            font-size: 28px;
        }

        .filter-form {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .filter-row {
            display: flex;
            gap: 15px;
            align-items: flex-end;
        }

        .form-group {
            flex: 1;
        }

        .transaction-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .transaction-row:last-child {
            border-bottom: none;
        }

        .transaction-type {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .transaction-deposit {
            background: #d1fae5;
            color: #065f46;
        }

        .transaction-withdrawal {
            background: #fef3c7;
            color: #92400e;
        }

        .transaction-credit {
            background: #dbeafe;
            color: #1e40af;
        }

        .transaction-debit {
            background: #fce7f3;
            color: #9d174d;
        }

        .transaction-details {
            flex: 1;
            padding: 0 15px;
        }

        .transaction-amount {
            font-weight: 600;
            font-size: 16px;
            min-width: 100px;
            text-align: right;
        }

        .amount-positive {
            color: var(--secondary);
        }

        .amount-negative {
            color: var(--danger);
        }

        .transaction-description {
            color: var(--gray);
            font-size: 14px;
            margin-top: 5px;
        }

        .no-transactions {
            text-align: center;
            padding: 40px;
            color: var(--gray);
        }

        .back-button {
            margin-bottom: 20px;
        }

        .download-btn {
            margin-left: 10px;
        }

        @media print {
            .no-print {
                display: none;
            }

            .filter-form {
                display: none;
            }

            .main-content {
                padding: 0;
            }

            .statement-header {
                background: none;
                color: black;
                border-bottom: 2px solid #000;
            }
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="back-button no-print">
            <a href="savings.php" class="btn">
                <i class="fas fa-arrow-left"></i> Back to Savings Accounts
            </a>
        </div>

        <div class="statement-header">
            <h1>Account Statement</h1>
            <p>Account Number: <?php echo $account['account_number']; ?></p>
            <p>Account Holder: <?php echo $account['full_name']; ?> (<?php echo $account['member_id']; ?>)</p>
        </div>

        <div class="account-info-grid">
            <div class="info-card">
                <h3>Current Balance</h3>
                <div class="info-value balance">$<?php echo number_format($account['balance'], 2); ?></div>
            </div>

            <div class="info-card">
                <h3>Account Type</h3>
                <div class="info-value"><?php echo ucfirst($account['account_type']); ?></div>
            </div>

            <div class="info-card">
                <h3>Interest Rate</h3>
                <div class="info-value"><?php echo $account['interest_rate']; ?>% p.a.</div>
            </div>

            <div class="info-card">
                <h3>Last Updated</h3>
                <div class="info-value"><?php echo date('M d, Y', strtotime($account['last_updated'])); ?></div>
            </div>
        </div>

        <div class="filter-form no-print">
            <form method="GET" action="">
                <input type="hidden" name="account" value="<?php echo $account_number; ?>">

                <div class="filter-row">
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="date" name="start_date" value="<?php echo $start_date; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" name="end_date" value="<?php echo $end_date; ?>" required>
                    </div>

                    <button type="submit" name="filter" class="btn">
                        <i class="fas fa-filter"></i> Filter
                    </button>

                    <a href="account_statement.php?account=<?php echo $account_number; ?>" class="btn" style="background: var(--gray);">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </form>
        </div>

        <div class="section">
            <div class="section-header">
                <h2 class="section-title">
                    Transaction History
                    <small>(Showing <?php echo count($transactions); ?> transactions)</small>
                </h2>
                <div class="no-print">
                    <button onclick="window.print()" class="btn">
                        <i class="fas fa-print"></i> Print Statement
                    </button>
                    <a href="account_statement.php?account=<?php echo $account_number; ?>&download=1&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>"
                        class="btn download-btn">
                        <i class="fas fa-download"></i> Download CSV
                    </a>
                </div>
            </div>

            <?php if (empty($transactions)): ?>
                <div class="no-transactions">
                    <i class="fas fa-exchange-alt fa-3x" style="color: var(--light-gray); margin-bottom: 20px;"></i>
                    <h3>No Transactions Found</h3>
                    <p>There are no transactions for this account in the selected period.</p>
                </div>
            <?php else: ?>
                <div style="background: white; border-radius: 10px; overflow: hidden;">
                    <?php foreach ($transactions as $transaction): ?>
                        <div class="transaction-row">
                            <div style="min-width: 100px;">
                                <span class="transaction-type transaction-<?php echo $transaction['transaction_type']; ?>">
                                    <?php echo ucfirst($transaction['transaction_type']); ?>
                                </span>
                                <div style="font-size: 12px; color: var(--gray); margin-top: 5px;">
                                    <?php echo date('M d, Y', strtotime($transaction['transaction_date'])); ?>
                                </div>
                            </div>

                            <div class="transaction-details">
                                <div style="font-weight: 500;"><?php echo $transaction['transaction_id']; ?></div>
                                <div class="transaction-description"><?php echo $transaction['description']; ?></div>
                            </div>

                            <div class="transaction-amount <?php echo $transaction['transaction_type'] == 'deposit' ? 'amount-positive' : 'amount-negative'; ?>">
                                <?php echo $transaction['transaction_type'] == 'deposit' ? '+' : '-'; ?>
                                $<?php echo number_format($transaction['amount'], 2); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Transaction Summary -->
                <div class="account-info-grid" style="margin-top: 30px;">
                    <div class="info-card">
                        <h3>Total Deposits</h3>
                        <div class="info-value amount-positive">+ $<?php echo number_format($total_deposits, 2); ?></div>
                    </div>

                    <div class="info-card">
                        <h3>Total Withdrawals</h3>
                        <div class="info-value amount-negative">- $<?php echo number_format($total_withdrawals, 2); ?></div>
                    </div>

                    <div class="info-card">
                        <h3>Net Change</h3>
                        <div class="info-value <?php echo ($total_deposits - $total_withdrawals) >= 0 ? 'amount-positive' : 'amount-negative'; ?>">
                            <?php echo ($total_deposits - $total_withdrawals) >= 0 ? '+' : ''; ?>
                            $<?php echo number_format($total_deposits - $total_withdrawals, 2); ?>
                        </div>
                    </div>

                    <div class="info-card">
                        <h3>Transaction Count</h3>
                        <div class="info-value"><?php echo $transaction_count; ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Set default dates for date inputs
        document.addEventListener('DOMContentLoaded', function() {
            // Set max date to today
            const today = new Date().toISOString().split('T')[0];
            document.querySelector('input[name="end_date"]').max = today;
            document.querySelector('input[name="start_date"]').max = today;

            // Set start date to first day of current month
            const firstDay = new Date();
            firstDay.setDate(1);
            document.querySelector('input[name="start_date"]').value = firstDay.toISOString().split('T')[0];

            // Set end date to today
            document.querySelector('input[name="end_date"]').value = today;
        });

        // Validate date range
        document.querySelector('form').addEventListener('submit', function(e) {
            const startDate = new Date(document.querySelector('input[name="start_date"]').value);
            const endDate = new Date(document.querySelector('input[name="end_date"]').value);

            if (startDate > endDate) {
                e.preventDefault();
                alert('Start date cannot be after end date!');
                return false;
            }
        });
    </script>
</body>

</html>