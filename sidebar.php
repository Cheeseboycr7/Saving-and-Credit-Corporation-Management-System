<?php
// sidebar.php - Reusable sidebar component
if (!isLoggedIn()) {
    redirect('index.php');
}
?>
<div class="sidebar">
    <div class="logo">
        <h2>SCC System</h2>
        <p>Saving & Credit Corp</p>
    </div>

    <div class="user-info">
        <h4><?php echo $_SESSION['full_name']; ?></h4>
        <span class="role"><?php echo ucfirst($_SESSION['role']); ?></span>
    </div>

    <div class="nav-menu">
        <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        <a href="members.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'members.php' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>Members</span>
        </a>
        <a href="savings.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'savings.php' ? 'active' : ''; ?>">
            <i class="fas fa-piggy-bank"></i>
            <span>Savings Accounts</span>
        </a>
        <a href="loans.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'loans.php' ? 'active' : ''; ?>">
            <i class="fas fa-hand-holding-usd"></i>
            <span>Loans</span>
        </a>
        <a href="transactions.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'transactions.php' ? 'active' : ''; ?>">
            <i class="fas fa-exchange-alt"></i>
            <span>Transactions</span>
        </a>
        <a href="reports .php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i>
            <span>Reports</span>
        </a>
        <?php if ($_SESSION['role'] == 'admin'): ?>
            <a href="users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                <i class="fas fa-user-cog"></i>
                <span>Users</span>
            </a>
        <?php endif; ?>
    </div>

    <div class="logout">
        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>