
<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';

date_default_timezone_set('Asia/Colombo');

$userId = (int) $_SESSION['user_id'];

$currentMonth = (int) date('n');
$currentYear = (int) date('Y');

$monthStart = date('Y-m-01');
$nextMonthStart = date('Y-m-01', strtotime('first day of next month'));

$monthName = date('F Y');

try {

    // 1. Current month's income and expenses
    $summarySql = "
        SELECT
            COALESCE(
                SUM(CASE WHEN transaction_type = 'income'
                    THEN amount ELSE 0 END), 0
            ) AS total_income,

            COALESCE(
                SUM(CASE WHEN transaction_type = 'expense'
                    THEN amount ELSE 0 END), 0
            ) AS total_expenses

        FROM transactions
        WHERE user_id = :user_id
          AND transaction_date >= :month_start
          AND transaction_date < :next_month_start
    ";

    $summaryStmt = $pdo->prepare($summarySql);

    $summaryStmt->execute([
        'user_id' => $userId,
        'month_start' => $monthStart,
        'next_month_start' => $nextMonthStart
    ]);

    $summary = $summaryStmt->fetch();

    $totalIncome = (float) $summary['total_income'];
    $totalExpenses = (float) $summary['total_expenses'];

    $balance = $totalIncome - $totalExpenses;


    // 2. Current month's total budget
    $budgetSql = "
        SELECT COALESCE(SUM(budget_amount), 0)
        FROM budgets
        WHERE user_id = :user_id
          AND budget_month = :budget_month
          AND budget_year = :budget_year
    ";

    $budgetStmt = $pdo->prepare($budgetSql);

    $budgetStmt->execute([
        'user_id' => $userId,
        'budget_month' => $currentMonth,
        'budget_year' => $currentYear
    ]);

    $totalBudget = (float) $budgetStmt->fetchColumn();


    // 3. Spending in budgeted categories
    $budgetSpentSql = "
        SELECT COALESCE(SUM(t.amount), 0)

        FROM transactions t

        INNER JOIN budgets b
            ON b.category_id = t.category_id
            AND b.user_id = t.user_id

        WHERE t.user_id = :user_id
          AND t.transaction_type = 'expense'
          AND t.transaction_date >= :month_start
          AND t.transaction_date < :next_month_start
          AND b.budget_month = :budget_month
          AND b.budget_year = :budget_year
    ";

    $budgetSpentStmt = $pdo->prepare($budgetSpentSql);

    $budgetSpentStmt->execute([
        'user_id' => $userId,
        'month_start' => $monthStart,
        'next_month_start' => $nextMonthStart,
        'budget_month' => $currentMonth,
        'budget_year' => $currentYear
    ]);

    $budgetSpent = (float) $budgetSpentStmt->fetchColumn();

    $budgetPercentage = 0;

    if ($totalBudget > 0) {
        $budgetPercentage = ($budgetSpent / $totalBudget) * 100;
    }

    $progressWidth = min($budgetPercentage, 100);


    // 4. Five most recent transactions
    $recentSql = "
        SELECT
            t.transaction_id,
            t.transaction_type,
            t.amount,
            t.description,
            t.transaction_date,
            c.category_name

        FROM transactions t

        INNER JOIN categories c
            ON c.category_id = t.category_id
            AND c.user_id = t.user_id

        WHERE t.user_id = :user_id

        ORDER BY t.transaction_date DESC,
                 t.transaction_id DESC

        LIMIT 5
    ";

    $recentStmt = $pdo->prepare($recentSql);
    $recentStmt->execute(['user_id' => $userId]);

    $recentTransactions = $recentStmt->fetchAll();


    // 5. Last six months' financial data
    $sixMonthsAgo = date(
        'Y-m-01',
        strtotime('-5 months', strtotime($monthStart))
    );

    $monthlySql = "
        SELECT
            DATE_FORMAT(transaction_date, '%Y-%m') AS month_key,

            COALESCE(
                SUM(CASE WHEN transaction_type = 'income'
                    THEN amount ELSE 0 END), 0
            ) AS income,

            COALESCE(
                SUM(CASE WHEN transaction_type = 'expense'
                    THEN amount ELSE 0 END), 0
            ) AS expenses

        FROM transactions

        WHERE user_id = :user_id
          AND transaction_date >= :start_date
          AND transaction_date < :next_month_start

        GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
        ORDER BY month_key ASC
    ";

    $monthlyStmt = $pdo->prepare($monthlySql);

    $monthlyStmt->execute([
        'user_id' => $userId,
        'start_date' => $sixMonthsAgo,
        'next_month_start' => $nextMonthStart
    ]);

    $monthlyResults = $monthlyStmt->fetchAll();

    $monthlyData = [];

    foreach ($monthlyResults as $row) {
        $monthlyData[$row['month_key']] = $row;
    }

    $chartMonths = [];

    for ($i = 5; $i >= 0; $i--) {

        $date = new DateTimeImmutable(
            $monthStart . ' 00:00:00'
        );

        $date = $date->modify("-$i months");

        $key = $date->format('Y-m');

        $chartMonths[] = [
            'label' => $date->format('M'),
            'income' => isset($monthlyData[$key])
                ? (float) $monthlyData[$key]['income'] : 0,
            'expenses' => isset($monthlyData[$key])
                ? (float) $monthlyData[$key]['expenses'] : 0
        ];
    }

    $chartMaximum = 0;

    foreach ($chartMonths as $month) {
        $chartMaximum = max(
            $chartMaximum,
            $month['income'],
            $month['expenses']
        );
    }

} catch (PDOException $e) {

    error_log('Dashboard error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to load the dashboard. Please try again later.');
}


// Format Sri Lankan Rupees
function formatMoney($amount) {
    return 'LKR ' . number_format((float) $amount, 2);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Personal Finance</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="dashboard-body">

<div class="app-layout">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="dashboard-container">

            <!-- Dashboard Heading -->
            <section class="dashboard-heading">

                <div>
                    <h1>Financial Overview</h1>

                    <p>
                        Welcome back,
                        <?php echo escape($_SESSION['full_name']); ?>!
                        Here's your financial summary.
                    </p>
                </div>

                <div class="current-date">
                    <?php echo escape($monthName); ?>
                </div>

            </section>


            <!-- Summary Cards -->
            <section class="summary-grid">

                <div class="summary-card income-card">
                    <div class="summary-card-top">
                        <span>Total Income</span>
                        <span class="summary-icon">↗</span>
                    </div>

                    <h2><?php echo formatMoney($totalIncome); ?></h2>
                    <p>Income received this month</p>
                </div>


                <div class="summary-card expense-card">
                    <div class="summary-card-top">
                        <span>Total Expenses</span>
                        <span class="summary-icon">↘</span>
                    </div>

                    <h2><?php echo formatMoney($totalExpenses); ?></h2>
                    <p>Money spent this month</p>
                </div>


                <div class="summary-card balance-card">
                    <div class="summary-card-top">
                        <span>Remaining Balance</span>
                        <span class="summary-icon">◈</span>
                    </div>

                    <h2><?php echo formatMoney($balance); ?></h2>
                    <p>Income minus expenses</p>
                </div>


                <div class="summary-card budget-card">
                    <div class="summary-card-top">
                        <span>Monthly Budget</span>
                        <span class="summary-icon">▤</span>
                    </div>

                    <h2><?php echo formatMoney($totalBudget); ?></h2>
                    <p>Budget set for this month</p>
                </div>

            </section>


            <!-- Budget Overview -->
            <section class="dashboard-section">

                <div class="section-heading">
                    <div>
                        <h2>Budget Overview</h2>
                        <p>Your spending against your monthly budget.</p>
                    </div>
                </div>

                <?php if ($totalBudget > 0): ?>

                    <div class="budget-information">

                        <div>
                            <span>Budget used</span>

                            <strong>
                                <?php echo number_format($budgetPercentage, 1); ?>%
                            </strong>
                        </div>

                        <div class="progress-track">
                            <div
                                class="progress-fill"
                                style="width: <?php echo $progressWidth; ?>%;"
                            ></div>
                        </div>

                        <div class="budget-details">
                            <span>
                                Spent: <?php echo formatMoney($budgetSpent); ?>
                            </span>

                            <span>
                                Budget: <?php echo formatMoney($totalBudget); ?>
                            </span>
                        </div>

                        <?php if ($budgetSpent > $totalBudget): ?>
                            <p class="budget-warning">
                                You have exceeded your monthly budget.
                            </p>
                        <?php else: ?>
                            <p class="budget-success">
                                You are within your monthly budget.
                            </p>
                        <?php endif; ?>

                    </div>

                <?php else: ?>

                    <div class="empty-state">
                        <p>You have not created a budget for this month yet.</p>
                        <p>
                            Visit Budget Management to create your monthly budget.
                        </p>
                    </div>

                <?php endif; ?>

            </section>


            <!-- Monthly Financial Summary -->
            <section class="dashboard-section">

                <div class="section-heading">
                    <div>
                        <h2>Monthly Financial Summary</h2>
                        <p>Income and expenses over the last six months.</p>
                    </div>
                </div>

                <div class="chart-container">

                    <div class="chart-legend">
                        <span>
                            <i class="legend-income"></i>
                            Income
                        </span>

                        <span>
                            <i class="legend-expense"></i>
                            Expenses
                        </span>
                    </div>

                    <?php foreach ($chartMonths as $month): ?>

                        <?php
                        $incomeHeight = $chartMaximum > 0
                            ? ($month['income'] / $chartMaximum) * 100
                            : 0;

                        $expenseHeight = $chartMaximum > 0
                            ? ($month['expenses'] / $chartMaximum) * 100
                            : 0;
                        ?>

                        <div class="chart-month">

                            <div class="chart-bars">

                                <div
                                    class="chart-bar income-bar"
                                    style="height: <?php echo $incomeHeight; ?>%;"
                                    title="Income: <?php echo escape(formatMoney($month['income'])); ?>"
                                ></div>

                                <div
                                    class="chart-bar expense-bar"
                                    style="height: <?php echo $expenseHeight; ?>%;"
                                    title="Expenses: <?php echo escape(formatMoney($month['expenses'])); ?>"
                                ></div>

                            </div>

                            <span><?php echo escape($month['label']); ?></span>

                        </div>

                    <?php endforeach; ?>

                </div>

                <?php if ($chartMaximum == 0): ?>
                    <p class="empty-chart-message">
                        No financial transactions are available for these months yet.
                    </p>
                <?php endif; ?>

            </section>


            <!-- Recent Transactions -->
            <section class="dashboard-section">

                <div class="section-heading">
                    <div>
                        <h2>Recent Transactions</h2>
                        <p>Your five most recent income and expense records.</p>
                    </div>
                </div>

                <?php if (!empty($recentTransactions)): ?>

                    <div class="table-wrapper">

                        <table class="transactions-table">

                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($recentTransactions as $transaction): ?>

                                    <tr>

                                        <td>
                                            <?php echo escape($transaction['category_name']); ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo escape(
                                                $transaction['description'] ?: '-'
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo escape(
                                                date(
                                                    'd M Y',
                                                    strtotime($transaction['transaction_date'])
                                                )
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <span class="transaction-type <?php
                                                echo $transaction['transaction_type'] === 'income'
                                                    ? 'type-income'
                                                    : 'type-expense';
                                            ?>">
                                                <?php
                                                echo escape(
                                                    ucfirst($transaction['transaction_type'])
                                                );
                                                ?>
                                            </span>
                                        </td>

                                        <td class="<?php
                                            echo $transaction['transaction_type'] === 'income'
                                                ? 'amount-income'
                                                : 'amount-expense';
                                        ?>">

                                            <?php
                                            echo $transaction['transaction_type'] === 'income'
                                                ? '+ '
                                                : '- ';
                                            ?>

                                            <?php echo formatMoney($transaction['amount']); ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="empty-state">
                        <h3>No transactions yet</h3>
                        <p>Your income and expense records will appear here.</p>
                        <p>Use the sidebar to add your first transaction.</p>
                    </div>

                <?php endif; ?>

            </section>


            <!-- Footer -->
            <footer class="dashboard-footer">
                Personal Finance Management System
            </footer>

        </div>

    </main>

</div>

</body>
</html>
