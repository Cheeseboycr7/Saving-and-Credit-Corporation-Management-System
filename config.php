<?php
// config.php - Database configuration and session management
session_start();

// Database connection
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'scc_management');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Helper functions
function sanitize($data)
{
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(strip_tags(trim($data))));
}

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function redirect($page)
{
    header("Location: $page");
    exit();
}

// Create tables if they don't exist
function initializeDatabase()
{
    global $conn;

    // Members table
    $members_table = "CREATE TABLE IF NOT EXISTS members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        member_id VARCHAR(20) UNIQUE NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        address TEXT NOT NULL,
        date_of_birth DATE NOT NULL,
        join_date DATE NOT NULL,
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    // Savings accounts table
    $savings_table = "CREATE TABLE IF NOT EXISTS savings_accounts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        account_number VARCHAR(20) UNIQUE NOT NULL,
        member_id VARCHAR(20) NOT NULL,
        account_type ENUM('regular', 'fixed', 'special') DEFAULT 'regular',
        balance DECIMAL(15,2) DEFAULT 0.00,
        interest_rate DECIMAL(5,2) DEFAULT 2.5,
        last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE
    )";

    // Loans table
    $loans_table = "CREATE TABLE IF NOT EXISTS loans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        loan_number VARCHAR(20) UNIQUE NOT NULL,
        member_id VARCHAR(20) NOT NULL,
        loan_amount DECIMAL(15,2) NOT NULL,
        interest_rate DECIMAL(5,2) NOT NULL,
        term_months INT NOT NULL,
        purpose VARCHAR(200),
        status ENUM('pending', 'approved', 'rejected', 'active', 'completed', 'defaulted') DEFAULT 'pending',
        approval_date DATE,
        disbursement_date DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE
    )";

    // Loan repayments table
    $repayments_table = "CREATE TABLE IF NOT EXISTS loan_repayments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        loan_number VARCHAR(20) NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        payment_date DATE NOT NULL,
        payment_method ENUM('cash', 'bank_transfer', 'check') DEFAULT 'cash',
        remarks TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (loan_number) REFERENCES loans(loan_number) ON DELETE CASCADE
    )";

    // Transactions table
    $transactions_table = "CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaction_id VARCHAR(20) UNIQUE NOT NULL,
        member_id VARCHAR(20) NOT NULL,
        account_number VARCHAR(20),
        transaction_type ENUM('deposit', 'withdrawal', 'loan_disbursement', 'loan_repayment') NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        balance_after DECIMAL(15,2),
        description TEXT,
        transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE
    )";

    // Users table (for system administrators)
    $users_table = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        role ENUM('admin', 'manager', 'staff') DEFAULT 'staff',
        status ENUM('active', 'inactive') DEFAULT 'active',
        last_login TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    // Execute table creation queries
    mysqli_query($conn, $members_table);
    mysqli_query($conn, $savings_table);
    mysqli_query($conn, $loans_table);
    mysqli_query($conn, $repayments_table);
    mysqli_query($conn, $transactions_table);
    mysqli_query($conn, $users_table);

    // Insert default admin user if not exists
    $check_user = mysqli_query($conn, "SELECT * FROM users WHERE username='admin'");
    if (mysqli_num_rows($check_user) == 0) {
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        mysqli_query($conn, "INSERT INTO users (username, password, full_name, role) VALUES ('admin', '$hashed_password', 'System Administrator', 'admin')");
    }
}

// Initialize database on first run
initializeDatabase();
