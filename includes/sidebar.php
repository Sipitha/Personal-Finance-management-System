
<?php
$currentPage = basename($_SERVER['PHP_SELF']);

$menuItems = [
    ['file' => 'dashboard.php', 'icon' => '⌂', 'label' => 'Dashboard'],
    ['file' => 'income.php', 'icon' => '↗', 'label' => 'Income Management'],
    ['file' => 'expense.php', 'icon' => '↘', 'label' => 'Expense Management'],
    ['file' => 'categories.php', 'icon' => '▦', 'label' => 'Categories'],
    ['file' => 'budgets.php', 'icon' => '▤', 'label' => 'Budget Management'],
    ['file' => 'savings_goals.php', 'icon' => '◎', 'label' => 'Savings Goals'],
    ['file' => 'analytics.php', 'icon' => '▥', 'label' => 'Analytics & Reports']
];
?>

<aside class="app-sidebar">

    <a href="dashboard.php" class="sidebar-brand">
        Personal<span>Finance</span>
    </a>

    <p class="sidebar-label">MAIN MENU</p>

    <nav class="sidebar-nav">
        <?php foreach ($menuItems as $item): ?>
            <a href="<?php echo htmlspecialchars($item['file']); ?>"
               class="sidebar-link <?php echo $currentPage === $item['file'] ? 'active' : ''; ?>">

                <span class="nav-icon">
                    <?php echo htmlspecialchars($item['icon']); ?>
                </span>

                <span><?php echo htmlspecialchars($item['label']); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">

        <div class="sidebar-user">
            <span class="user-icon">👤</span>
            <span><?php echo escape($_SESSION['full_name']); ?></span>
        </div>

        <form method="POST" action="logout.php">
            <input type="hidden" name="csrf_token"
                   value="<?php echo escape($_SESSION['csrf_token']); ?>">

            <button type="submit" class="sidebar-logout">
                <span class="nav-icon">⇥</span> Logout
            </button>
        </form>

    </div>

</aside>
