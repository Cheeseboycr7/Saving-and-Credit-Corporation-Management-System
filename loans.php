<?php
// loans.php - Loan Management
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

// Handle new loan application
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply_loan'])) {
    $loan_number = 'LN' . date('Ymd') . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    $member_id = sanitize($_POST['member_id']);
    $loan_amount = sanitize($_POST['loan_amount']);
    $interest_rate = sanitize($_POST['interest_rate']);
    $term_months = sanitize($_POST['term_months']);
    $purpose = sanitize($_POST['purpose']);

    // Calculate monthly payment
    $monthly_rate = $interest_rate / 100 / 12;
    $monthly_payment = ($loan_amount * $monthly_rate * pow(1 + $monthly_rate, $term_months)) / (pow(1 + $monthly_rate, $term_months) - 1);
    $total_payment = $monthly_payment * $term_months;

    $sql = "INSERT INTO loans (loan_number, member_id, loan_amount, interest_rate, term_months, purpose, monthly_payment, total_payment) 
            VALUES ('$loan_number', '$member_id', $loan_amount, $interest_rate, $term_months, '$purpose', $monthly_payment, $total_payment)";

    if (mysqli_query($conn, $sql)) {
        $success = "Loan application submitted successfully! Loan Number: $loan_number";
    } else {
        $error = "Error applying for loan: " . mysqli_error($conn);
    }
}

// Handle loan approval
if (isset($_GET['approve'])) {
    $loan_number = sanitize($_GET['approve']);
    $approval_date = date('Y-m-d');

    mysqli_query($conn, "UPDATE loans SET status = 'approved', approval_date = '$approval_date' WHERE loan_number = '$loan_number'");
    $success = "Loan $loan_number approved successfully!";
}

// Handle loan disbursement
if (isset($_GET['disburse'])) {
    $loan_number = sanitize($_GET['disburse']);
    $disbursement_date = date('Y-m-d');

    // Get loan details
    $loan_query = mysqli_query($conn, "SELECT * FROM loans WHERE loan_number = '$loan_number'");
    $loan = mysqli_fetch_assoc($loan_query);

    if ($loan) {
        // Update loan status
        mysqli_query($conn, "UPDATE loans SET status = 'active', disbursement_date = '$disbursement_date' WHERE loan_number = '$loan_number'");

        // Create transaction record for disbursement
        $transaction_id = 'TXN' . date('YmdHis') . rand(100, 999);
        mysqli_query($conn, "INSERT INTO transactions (transaction_id, member_id, transaction_type, amount, description) 
                            VALUES ('$transaction_id', '{$loan['member_id']}', 'loan_disbursement', {$loan['loan_amount']}, 'Loan disbursement - $loan_number')");

        $success = "Loan $loan_number disbursed successfully!";
    }
}

// Handle loan repayment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['repay_loan'])) {
    $loan_number = sanitize($_POST['loan_number']);
    $amount = sanitize($_POST['amount']);
    $payment_method = sanitize($_POST['payment_method']);
    $remarks = sanitize($_POST['remarks']);
    $payment_date = date('Y-m-d');

    // Get loan details
    $loan_query = mysqli_query($conn, "SELECT * FROM loans WHERE loan_number = '$loan_number'");
    $loan = mysqli_fetch_assoc($loan_query);

    if ($loan) {
        // Record repayment
        mysqli_query($conn, "INSERT INTO loan_repayments (loan_number, amount, payment_date, payment_method, remarks) 
                            VALUES ('$loan_number', $amount, '$payment_date', '$payment_method', '$remarks')");

        // Create transaction record
        $transaction_id = 'TXN' . date('YmdHis') . rand(100, 999);
        mysqli_query($conn, "INSERT INTO transactions (transaction_id, member_id, transaction_type, amount, description) 
                            VALUES ('$transaction_id', '{$loan['member_id']}', 'loan_repayment', $amount, 'Loan repayment - $loan_number')");

        // Check if loan is fully paid
        $total_repaid = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM loan_repayments WHERE loan_number = '$loan_number'"))['total'];

        if ($total_repaid >= $loan['total_payment']) {
            mysqli_query($conn, "UPDATE loans SET status = 'completed' WHERE loan_number = '$loan_number'");
        }

        $success = "Loan repayment of $" . number_format($amount, 2) . " recorded successfully!";
    }
}

// Get all loans
$loans = mysqli_query($conn, "SELECT l.*, m.full_name, m.phone 
                             FROM loans l 
                             JOIN members m ON l.member_id = m.member_id
                             ORDER BY l.created_at DESC");
$all_loans = mysqli_fetch_all($loans, MYSQLI_ASSOC);

// Get pending loans for dashboard
$pending_loans = mysqli_query($conn, "SELECT l.*, m.full_name FROM loans l 
                                     JOIN members m ON l.member_id = m.member_id 
                                     WHERE l.status = 'pending' 
                                     ORDER BY l.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Management - SCC Management System</title>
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
            max-width: 600px;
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

        .btn-approve {
            background: var(--secondary);
        }

        .btn-approve:hover {
            background: #059669;
        }

        .btn-disburse {
            background: var(--primary);
        }

        .btn-disburse:hover {
            background: var(--primary-dark);
        }

        .btn-repay {
            background: var(--warning);
        }

        .btn-repay:hover {
            background: #d97706;
        }

        .btn-reject {
            background: var(--danger);
        }

        .btn-reject:hover {
            background: #dc2626;
        }

        .btn-view {
            background: var(--gray);
        }

        .btn-view:hover {
            background: #4b5563;
        }

        .loan-calculator {
            background: #f0f9ff;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #bae6fd;
        }

        .calculator-result {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            border: 1px solid var(--light-gray);
        }

        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .loan-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        }

        .stat-box h3 {
            font-size: 24px;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-box p {
            color: var(--gray);
            font-size: 14px;
        }

        .status-defaulted {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-completed {
            background: #dcfce7;
            color: #166534;
        }

        .status-active {
            background: #dbeafe;
            color: #1e40af;
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1>Loan Management</h1>
            <button onclick="openApplyLoanModal()" class="btn btn-approve">
                <i class="fas fa-file-signature"></i> Apply for Loan
            </button>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Loan Statistics -->
        <div class="loan-stats">
            <?php
            $stats_sql = "SELECT 
                SUM(CASE WHEN status = 'active' THEN loan_amount ELSE 0 END) as active_amount,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count
                FROM loans";
            $stats = mysqli_fetch_assoc(mysqli_query($conn, $stats_sql));
            ?>
            <div class="stat-box">
                <h3>$<?php echo number_format($stats['active_amount'], 2); ?></h3>
                <p>Active Loan Amount</p>
            </div>
            <div class="stat-box">
                <h3><?php echo $stats['active_count']; ?></h3>
                <p>Active Loans</p>
            </div>
            <div class="stat-box">
                <h3><?php echo $stats['pending_count']; ?></h3>
                <p>Pending Applications</p>
            </div>
            <div class="stat-box">
                <h3><?php echo $stats['completed_count']; ?></h3>
                <p>Completed Loans</p>
            </div>
        </div>

        <!-- Loan Calculator -->
        <div class="loan-calculator">
            <h3>Loan Calculator</h3>
            <div class="form-row">
                <div class="form-group">
                    <label>Loan Amount ($)</label>
                    <input type="number" id="calc_amount" value="1000" min="100" step="100">
                </div>
                <div class="form-group">
                    <label>Interest Rate (%)</label>
                    <input type="number" id="calc_rate" value="12" min="1" step="0.1">
                </div>
                <div class="form-group">
                    <label>Term (Months)</label>
                    <input type="number" id="calc_term" value="12" min="1" step="1">
                </div>
            </div>
            <button onclick="calculateLoan()" class="btn btn-small">Calculate</button>

            <div id="calculatorResult" class="calculator-result" style="display: none;">
                <h4>Calculation Results</h4>
                <p>Monthly Payment: $<span id="monthly_payment">0.00</span></p>
                <p>Total Payment: $<span id="total_payment">0.00</span></p>
                <p>Total Interest: $<span id="total_interest">0.00</span></p>
            </div>
        </div>

        <!-- Pending Loans -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">Pending Loan Applications</h2>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Loan Number</th>
                        <th>Member</th>
                        <th>Amount</th>
                        <th>Interest Rate</th>
                        <th>Term</th>
                        <th>Purpose</th>
                        <th>Applied Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($loan = mysqli_fetch_assoc($pending_loans)): ?>
                        <tr>
                            <td><?php echo $loan['loan_number']; ?></td>
                            <td><?php echo $loan['full_name']; ?></td>
                            <td>$<?php echo number_format($loan['loan_amount'], 2); ?></td>
                            <td><?php echo $loan['interest_rate']; ?>%</td>
                            <td><?php echo $loan['term_months']; ?> months</td>
                            <td><?php echo $loan['purpose']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($loan['created_at'])); ?></td>
                            <td class="action-buttons">
                                <a href="?approve=<?php echo $loan['loan_number']; ?>" class="btn btn-small btn-approve" onclick="return confirm('Approve this loan?')">
                                    <i class="fas fa-check"></i> Approve
                                </a>
                                <a href="?reject=<?php echo $loan['loan_number']; ?>" class="btn btn-small btn-reject" onclick="return confirm('Reject this loan?')">
                                    <i class="fas fa-times"></i> Reject
                                </a>
                                <button onclick="viewLoanDetails('<?php echo $loan['loan_number']; ?>')" class="btn btn-small btn-view">
                                    <i class="fas fa-eye"></i> View
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- All Loans -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">All Loans</h2>
                <button onclick="openRepayModal()" class="btn btn-repay">
                    <i class="fas fa-money-check"></i> Record Repayment
                </button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Loan Number</th>
                        <th>Member</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Disbursement Date</th>
                        <th>Term</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_loans as $loan): ?>
                        <tr>
                            <td><?php echo $loan['loan_number']; ?></td>
                            <td><?php echo $loan['full_name']; ?></td>
                            <td>$<?php echo number_format($loan['loan_amount'], 2); ?></td>
                            <td>
                                <span class="status status-<?php echo $loan['status']; ?>">
                                    <?php echo ucfirst($loan['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo $loan['disbursement_date'] ? date('M d, Y', strtotime($loan['disbursement_date'])) : 'Not disbursed'; ?>
                            </td>
                            <td><?php echo $loan['term_months']; ?> months</td>
                            <td class="action-buttons">
                                <?php if ($loan['status'] == 'approved'): ?>
                                    <a href="?disburse=<?php echo $loan['loan_number']; ?>" class="btn btn-small btn-disburse" onclick="return confirm('Disburse this loan?')">
                                        <i class="fas fa-hand-holding-usd"></i> Disburse
                                    </a>
                                <?php endif; ?>
                                <?php if ($loan['status'] == 'active'): ?>
                                    <button onclick="quickRepay('<?php echo $loan['loan_number']; ?>')" class="btn btn-small btn-repay">
                                        <i class="fas fa-coins"></i> Repay
                                    </button>
                                <?php endif; ?>
                                <button onclick="viewLoanDetails('<?php echo $loan['loan_number']; ?>')" class="btn btn-small btn-view">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Apply Loan Modal -->
    <div id="applyLoanModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeApplyLoanModal()">&times;</span>
            <h2>Apply for New Loan</h2>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Member ID *</label>
                    <input type="text" name="member_id" required placeholder="Enter member ID">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Loan Amount ($) *</label>
                        <input type="number" name="loan_amount" min="100" step="100" required>
                    </div>
                    <div class="form-group">
                        <label>Interest Rate (%) *</label>
                        <input type="number" name="interest_rate" min="1" max="30" step="0.1" value="12" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Term (Months) *</label>
                        <select name="term_months" required>
                            <option value="6">6 months</option>
                            <option value="12" selected>12 months</option>
                            <option value="24">24 months</option>
                            <option value="36">36 months</option>
                            <option value="48">48 months</option>
                            <option value="60">60 months</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Purpose</label>
                        <select name="purpose">
                            <option value="Business">Business</option>
                            <option value="Education">Education</option>
                            <option value="Home Improvement">Home Improvement</option>
                            <option value="Medical">Medical</option>
                            <option value="Personal">Personal</option>
                            <option value="Vehicle">Vehicle</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>

                <button type="submit" name="apply_loan" class="btn btn-approve">
                    <i class="fas fa-paper-plane"></i> Submit Application
                </button>
            </form>
        </div>
    </div>

    <!-- Repay Loan Modal -->
    <div id="repayLoanModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeRepayModal()">&times;</span>
            <h2>Record Loan Repayment</h2>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Loan Number *</label>
                    <input type="text" id="repay_loan_number" name="loan_number" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Amount ($) *</label>
                        <input type="number" name="amount" step="0.01" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Payment Method *</label>
                        <select name="payment_method" required>
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="check">Check</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Remarks</label>
                    <textarea name="remarks" rows="3" placeholder="e.g., Partial payment, Monthly installment, etc."></textarea>
                </div>

                <button type="submit" name="repay_loan" class="btn btn-repay">
                    <i class="fas fa-check"></i> Record Repayment
                </button>
            </form>
        </div>
    </div>

    <script>
        function openApplyLoanModal() {
            document.getElementById('applyLoanModal').style.display = 'block';
        }

        function closeApplyLoanModal() {
            document.getElementById('applyLoanModal').style.display = 'none';
        }

        function openRepayModal() {
            document.getElementById('repayLoanModal').style.display = 'block';
        }

        function closeRepayModal() {
            document.getElementById('repayLoanModal').style.display = 'none';
        }

        function quickRepay(loanNumber) {
            document.getElementById('repay_loan_number').value = loanNumber;
            openRepayModal();
        }

        function viewLoanDetails(loanNumber) {
            // In a complete system, this would open a detailed view
            alert('Viewing details for loan: ' + loanNumber + '\nThis would show repayment schedule and history in a complete system.');
        }

        function calculateLoan() {
            const amount = parseFloat(document.getElementById('calc_amount').value);
            const rate = parseFloat(document.getElementById('calc_rate').value);
            const term = parseInt(document.getElementById('calc_term').value);

            const monthlyRate = rate / 100 / 12;
            const monthlyPayment = (amount * monthlyRate * Math.pow(1 + monthlyRate, term)) / (Math.pow(1 + monthlyRate, term) - 1);
            const totalPayment = monthlyPayment * term;
            const totalInterest = totalPayment - amount;

            document.getElementById('monthly_payment').textContent = monthlyPayment.toFixed(2);
            document.getElementById('total_payment').textContent = totalPayment.toFixed(2);
            document.getElementById('total_interest').textContent = totalInterest.toFixed(2);

            document.getElementById('calculatorResult').style.display = 'block';
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            const modals = ['applyLoanModal', 'repayLoanModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
        }

        // Initialize calculator
        calculateLoan();
    </script>
</body>

</html>