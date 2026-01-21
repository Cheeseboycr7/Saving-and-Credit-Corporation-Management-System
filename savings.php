<?php
// savings.php - Savings Accounts Management
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

// Handle deposit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['deposit'])) {
    $account_number = sanitize($_POST['account_number']);
    $amount = sanitize($_POST['amount']);
    $description = sanitize($_POST['description']);

    // Get member_id from account
    $account_query = mysqli_query($conn, "SELECT member_id FROM savings_accounts WHERE account_number = '$account_number'");
    if (mysqli_num_rows($account_query) > 0) {
        $account = mysqli_fetch_assoc($account_query);
        $member_id = $account['member_id'];

        // Update account balance
        mysqli_query($conn, "UPDATE savings_accounts SET balance = balance + $amount WHERE account_number = '$account_number'");

        // Get new balance
        $balance_result = mysqli_query($conn, "SELECT balance FROM savings_accounts WHERE account_number = '$account_number'");
        $balance = mysqli_fetch_assoc($balance_result)['balance'];

        // Create transaction record
        $transaction_id = 'TXN' . date('YmdHis') . rand(100, 999);
        mysqli_query($conn, "INSERT INTO transactions (transaction_id, member_id, account_number, transaction_type, amount, balance_after, description) 
                            VALUES ('$transaction_id', '$member_id', '$account_number', 'deposit', $amount, $balance, '$description')");

        $success = "Deposit of $" . number_format($amount, 2) . " successful! Transaction ID: $transaction_id";
    } else {
        $error = "Account not found!";
    }
}

// Handle withdrawal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['withdraw'])) {
    $account_number = sanitize($_POST['account_number']);
    $amount = sanitize($_POST['amount']);
    $description = sanitize($_POST['description']);

    // Check if sufficient balance
    $balance_result = mysqli_query($conn, "SELECT balance, member_id FROM savings_accounts WHERE account_number = '$account_number'");
    if (mysqli_num_rows($balance_result) > 0) {
        $account = mysqli_fetch_assoc($balance_result);

        if ($account['balance'] >= $amount) {
            // Update account balance
            mysqli_query($conn, "UPDATE savings_accounts SET balance = balance - $amount WHERE account_number = '$account_number'");

            // Get new balance
            $new_balance = $account['balance'] - $amount;

            // Create transaction record
            $transaction_id = 'TXN' . date('YmdHis') . rand(100, 999);
            mysqli_query($conn, "INSERT INTO transactions (transaction_id, member_id, account_number, transaction_type, amount, balance_after, description) 
                                VALUES ('$transaction_id', '{$account['member_id']}', '$account_number', 'withdrawal', $amount, $new_balance, '$description')");

            $success = "Withdrawal of $" . number_format($amount, 2) . " successful! Transaction ID: $transaction_id";
        } else {
            $error = "Insufficient balance! Available balance: $" . number_format($account['balance'], 2);
        }
    } else {
        $error = "Account not found!";
    }
}

// Handle account search
$search = '';
$accounts = [];
if (isset($_GET['search'])) {
    $search = sanitize($_GET['search']);
    $sql = "SELECT sa.*, m.full_name, m.email, m.phone 
            FROM savings_accounts sa 
            JOIN members m ON sa.member_id = m.member_id
            WHERE sa.account_number LIKE '%$search%' OR 
                  m.full_name LIKE '%$search%' OR 
                  m.member_id LIKE '%$search%'";
} else {
    $sql = "SELECT sa.*, m.full_name, m.email, m.phone 
            FROM savings_accounts sa 
            JOIN members m ON sa.member_id = m.member_id
            ORDER BY sa.last_updated DESC";
}

$result = mysqli_query($conn, $sql);
$accounts = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Savings Accounts - SCC Management System</title>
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

        .btn-deposit {
            background: var(--secondary);
        }

        .btn-deposit:hover {
            background: #059669;
        }

        .btn-withdraw {
            background: var(--warning);
        }

        .btn-withdraw:hover {
            background: #d97706;
        }

        .btn-view {
            background: var(--primary);
        }

        .btn-view:hover {
            background: var(--primary-dark);
        }

        .balance {
            font-weight: 600;
            font-size: 16px;
        }

        .balance-positive {
            color: var(--secondary);
        }

        .search-container {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-container input {
            flex: 1;
        }

        .tabs {
            display: flex;
            border-bottom: 1px solid var(--light-gray);
            margin-bottom: 20px;
        }

        .tab {
            padding: 12px 24px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            font-weight: 500;
            color: var(--gray);
        }

        .tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1>Savings Accounts Management</h1>
            <div>
                <button onclick="openDepositModal()" class="btn btn-deposit">
                    <i class="fas fa-money-bill-wave"></i> Deposit
                </button>
                <button onclick="openWithdrawModal()" class="btn btn-withdraw">
                    <i class="fas fa-hand-holding-usd"></i> Withdraw
                </button>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="tabs">
            <div class="tab active" onclick="switchTab('all-accounts')">All Accounts</div>
            <div class="tab" onclick="switchTab('transactions')">Recent Transactions</div>
        </div>

        <!-- All Accounts Tab -->
        <div id="all-accounts" class="tab-content active">
            <div class="section">
                <div class="section-header">
                    <h2 class="section-title">Savings Accounts</h2>
                    <div class="search-container">
                        <form method="GET" action="">
                            <input type="text" name="search" placeholder="Search by account number, member name or ID..." value="<?php echo $search; ?>">
                            <button type="submit" class="btn btn-small">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <?php if ($search): ?>
                                <a href="savings.php" class="btn btn-small" style="background: var(--gray);">
                                    Clear
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Account Number</th>
                            <th>Member Name</th>
                            <th>Member ID</th>
                            <th>Account Type</th>
                            <th>Balance</th>
                            <th>Interest Rate</th>
                            <th>Last Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($accounts as $account): ?>
                            <tr>
                                <td><?php echo $account['account_number']; ?></td>
                                <td><?php echo $account['full_name']; ?></td>
                                <td><?php echo $account['member_id']; ?></td>
                                <td>
                                    <span class="status status-<?php echo $account['account_type']; ?>">
                                        <?php echo ucfirst($account['account_type']); ?>
                                    </span>
                                </td>
                                <td class="balance balance-positive">$<?php echo number_format($account['balance'], 2); ?></td>
                                <td><?php echo $account['interest_rate']; ?>%</td>
                                <td><?php echo date('M d, Y', strtotime($account['last_updated'])); ?></td>
                                <td class="action-buttons">
                                    <button onclick="quickDeposit('<?php echo $account['account_number']; ?>', '<?php echo $account['full_name']; ?>')" class="btn btn-small btn-deposit">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                    <button onclick="quickWithdraw('<?php echo $account['account_number']; ?>', '<?php echo $account['full_name']; ?>', <?php echo $account['balance']; ?>)" class="btn btn-small btn-withdraw">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <a href="account_statement.php?account=<?php echo $account['account_number']; ?>" class="btn btn-small btn-view">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Transactions Tab -->
        <div id="transactions" class="tab-content">
            <div class="section">
                <div class="section-header">
                    <h2 class="section-title">Recent Savings Transactions</h2>
                </div>

                <?php
                $transactions = mysqli_query($conn, "SELECT t.*, m.full_name, sa.account_number 
                                                    FROM transactions t 
                                                    JOIN members m ON t.member_id = m.member_id
                                                    LEFT JOIN savings_accounts sa ON t.account_number = sa.account_number
                                                    WHERE t.transaction_type IN ('deposit', 'withdrawal')
                                                    ORDER BY t.transaction_date DESC 
                                                    LIMIT 20");
                ?>

                <table>
                    <thead>
                        <tr>
                            <th>Transaction ID</th>
                            <th>Account</th>
                            <th>Member</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Balance After</th>
                            <th>Description</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($transaction = mysqli_fetch_assoc($transactions)): ?>
                            <tr>
                                <td><?php echo $transaction['transaction_id']; ?></td>
                                <td><?php echo $transaction['account_number']; ?></td>
                                <td><?php echo $transaction['full_name']; ?></td>
                                <td>
                                    <span class="status status-<?php echo $transaction['transaction_type']; ?>">
                                        <?php echo ucfirst($transaction['transaction_type']); ?>
                                    </span>
                                </td>
                                <td class="balance <?php echo $transaction['transaction_type'] == 'deposit' ? 'balance-positive' : ''; ?>">
                                    $<?php echo number_format($transaction['amount'], 2); ?>
                                </td>
                                <td>$<?php echo number_format($transaction['balance_after'], 2); ?></td>
                                <td><?php echo $transaction['description']; ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($transaction['transaction_date'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Deposit Modal -->
    <div id="depositModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeDepositModal()">&times;</span>
            <h2>Deposit Funds</h2>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Account Number *</label>
                    <input type="text" id="deposit_account" name="account_number" required>
                </div>

                <div class="form-group">
                    <label>Amount ($) *</label>
                    <input type="number" name="amount" step="0.01" min="1" required>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" placeholder="e.g., Cash deposit, Bank transfer, etc."></textarea>
                </div>

                <button type="submit" name="deposit" class="btn btn-deposit">
                    <i class="fas fa-check"></i> Process Deposit
                </button>
            </form>
        </div>
    </div>

    <!-- Withdrawal Modal -->
    <div id="withdrawModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeWithdrawModal()">&times;</span>
            <h2>Withdraw Funds</h2>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Account Number *</label>
                    <input type="text" id="withdraw_account" name="account_number" required>
                </div>

                <div class="form-group">
                    <label>Amount ($) *</label>
                    <input type="number" id="withdraw_amount" name="amount" step="0.01" min="1" required>
                </div>

                <div class="form-group">
                    <label>Available Balance: $<span id="available_balance">0.00</span></label>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" placeholder="e.g., Cash withdrawal, etc."></textarea>
                </div>

                <button type="submit" name="withdraw" class="btn btn-withdraw">
                    <i class="fas fa-check"></i> Process Withdrawal
                </button>
            </form>
        </div>
    </div>

    <script>
        function openDepositModal() {
            document.getElementById('depositModal').style.display = 'block';
        }

        function closeDepositModal() {
            document.getElementById('depositModal').style.display = 'none';
        }

        function openWithdrawModal() {
            document.getElementById('withdrawModal').style.display = 'block';
        }

        function closeWithdrawModal() {
            document.getElementById('withdrawModal').style.display = 'none';
        }

        function quickDeposit(accountNumber, memberName) {
            document.getElementById('deposit_account').value = accountNumber;
            openDepositModal();
        }

        function quickWithdraw(accountNumber, memberName, balance) {
            document.getElementById('withdraw_account').value = accountNumber;
            document.getElementById('available_balance').textContent = balance.toFixed(2);
            document.getElementById('withdraw_amount').max = balance;
            openWithdrawModal();
        }

        function switchTab(tabName) {
            // Update tab styling
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');

            // Show selected tab content
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById(tabName).classList.add('active');
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            var depositModal = document.getElementById('depositModal');
            var withdrawModal = document.getElementById('withdrawModal');

            if (event.target == depositModal) {
                depositModal.style.display = 'none';
            }
            if (event.target == withdrawModal) {
                withdrawModal.style.display = 'none';
            }
        }
    </script>
</body>

</html>