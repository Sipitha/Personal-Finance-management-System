
<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/session.php";
require_once __DIR__ . "/includes/auth_check.php";

$userId = (int)$_SESSION['user_id'];

function validAnalyticsDate($date) {
    if (!is_string($date)) {
        return false;
    }

    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

// Default report period: beginning of current year to today
$startDate = $_GET['start_date'] ?? date('Y-01-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

$error = "";

if (
    !validAnalyticsDate($startDate) ||
    !validAnalyticsDate($endDate) ||
    $startDate > $endDate
) {
    $error = "Please select a valid date range.";
    $startDate = date('Y-01-01');
    $endDate = date('Y-m-d');
}

// Get total income
$incomeQuery = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM transactions
    WHERE user_id = :user_id
    AND transaction_type = 'income'
    AND transaction_date BETWEEN :start_date AND :end_date
");

$incomeQuery->execute([
    'user_id' => $userId,
    'start_date' => $startDate,
    'end_date' => $endDate
]);

$totalIncome = (float)$incomeQuery->fetchColumn();

// Get total expenses
$expenseQuery = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM transactions
    WHERE user_id = :user_id
    AND transaction_type = 'expense'
    AND transaction_date BETWEEN :start_date AND :end_date
");

$expenseQuery->execute([
    'user_id' => $userId,
    'start_date' => $startDate,
    'end_date' => $endDate
]);

$totalExpenses = (float)$expenseQuery->fetchColumn();

// Calculate balance
$balance = $totalIncome - $totalExpenses;

// Get total savings contributions during selected period
$savingsQuery = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM savings_contributions
    WHERE user_id = :user_id
    AND contribution_date BETWEEN :start_date AND :end_date
");

$savingsQuery->execute([
    'user_id' => $userId,
    'start_date' => $startDate,
    'end_date' => $endDate
]);

$totalSavings = (float)$savingsQuery->fetchColumn();

// Monthly income and expense comparison
$monthlyQuery = $pdo->prepare("
    SELECT
        DATE_FORMAT(transaction_date, '%Y-%m') AS report_month,
        SUM(
            CASE
                WHEN transaction_type = 'income' THEN amount
                ELSE 0
            END
        ) AS monthly_income,
        SUM(
            CASE
                WHEN transaction_type = 'expense' THEN amount
                ELSE 0
            END
        ) AS monthly_expenses
    FROM transactions
    WHERE user_id = :user_id
    AND transaction_date BETWEEN :start_date AND :end_date
    GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
    ORDER BY report_month ASC
");

$monthlyQuery->execute([
    'user_id' => $userId,
    'start_date' => $startDate,
    'end_date' => $endDate
]);

$monthlyData = $monthlyQuery->fetchAll();

// Prepare monthly chart data
$monthlyLabels = [];
$monthlyIncome = [];
$monthlyExpenses = [];

foreach ($monthlyData as $row) {
    $monthDate = DateTime::createFromFormat(
        '!Y-m',
        $row['report_month']
    );

    $monthlyLabels[] = $monthDate
        ? $monthDate->format('M Y')
        : $row['report_month'];

    $monthlyIncome[] = (float)$row['monthly_income'];
    $monthlyExpenses[] = (float)$row['monthly_expenses'];
}

// Expense breakdown by category
$categoryQuery = $pdo->prepare("
    SELECT
        c.category_name,
        SUM(t.amount) AS category_total
    FROM transactions t
    INNER JOIN categories c
        ON t.category_id = c.category_id
        AND t.user_id = c.user_id
    WHERE t.user_id = :user_id
    AND t.transaction_type = 'expense'
    AND t.transaction_date BETWEEN :start_date AND :end_date
    GROUP BY c.category_id, c.category_name
    ORDER BY category_total DESC
");

$categoryQuery->execute([
    'user_id' => $userId,
    'start_date' => $startDate,
    'end_date' => $endDate
]);

$categoryData = $categoryQuery->fetchAll();

$categoryLabels = [];
$categoryAmounts = [];

foreach ($categoryData as $row) {
    $categoryLabels[] = $row['category_name'];
    $categoryAmounts[] = (float)$row['category_total'];
}

// Detailed transaction report
$transactionQuery = $pdo->prepare("
    SELECT
        t.transaction_date,
        t.transaction_type,
        t.amount,
        t.description,
        c.category_name
    FROM transactions t
    INNER JOIN categories c
        ON t.category_id = c.category_id
        AND t.user_id = c.user_id
    WHERE t.user_id = :user_id
    AND t.transaction_date BETWEEN :start_date AND :end_date
    ORDER BY t.transaction_date DESC, t.transaction_id DESC
");

$transactionQuery->execute([
    'user_id' => $userId,
    'start_date' => $startDate,
    'end_date' => $endDate
]);

$transactions = $transactionQuery->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Financial Analytics | PFMS</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="dashboard-body">

<div class="app-layout">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="dashboard-container page-content">

            <div class="page-heading">
                <h1>Financial Analytics & Reports</h1>
                <p>Understand your income, expenses and savings.</p>
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    <?= escape($error) ?>
                </div>
            <?php endif; ?>

            <!-- Date Filter -->
            <div class="content-card">

                <h2>Filter Financial Report</h2>

                <form method="GET" action="analytics.php">

                    <div class="form-group">
                        <label for="start_date">Start Date</label>

                        <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            value="<?= escape($startDate) ?>"
                            max="<?= date('Y-m-d') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="end_date">End Date</label>

                        <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            value="<?= escape($endDate) ?>"
                            max="<?= date('Y-m-d') ?>"
                            required
                        >
                    </div>

                    <button type="submit" class="btn-primary">
                        Generate Report
                    </button>

                    <a href="analytics.php">Reset</a>

                </form>

            </div>

            <!-- Financial Summary -->
            <div class="analytics-summary">

                <div class="analytics-card">
                    <h3>Total Income</h3>
                    <p class="analytics-income">
                        Rs. <?= number_format($totalIncome, 2) ?>
                    </p>
                </div>

                <div class="analytics-card">
                    <h3>Total Expenses</h3>
                    <p class="analytics-expense">
                        Rs. <?= number_format($totalExpenses, 2) ?>
                    </p>
                </div>

                <div class="analytics-card">
                    <h3>Available Balance</h3>
                    <p class="<?= $balance >= 0 ? 'analytics-income' : 'analytics-expense' ?>">
                        Rs. <?= number_format($balance, 2) ?>
                    </p>
                </div>

                <div class="analytics-card">
                    <h3>Savings Contributions</h3>
                    <p class="analytics-savings">
                        Rs. <?= number_format($totalSavings, 2) ?>
                    </p>
                </div>

            </div>

            <!-- Monthly Comparison Chart -->
            <div class="content-card">

                <h2>Monthly Income vs Expenses</h2>

                <?php if (count($monthlyData) > 0): ?>
                    <div class="analytics-chart">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                <?php else: ?>
                    <p>No transaction data available for this period.</p>
                <?php endif; ?>

            </div>

            <!-- Category Breakdown -->
            <div class="content-card">

                <h2>Expense Category Breakdown</h2>

                <?php if (count($categoryData) > 0): ?>

                    <div class="analytics-chart analytics-pie">
                        <canvas id="categoryChart"></canvas>
                    </div>

                    <div class="table-responsive">

                        <table class="finance-table">

                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th>Total Expenses</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($categoryData as $category): ?>

                                    <tr>
                                        <td>
                                            <?= escape($category['category_name']) ?>
                                        </td>

                                        <td>
                                            Rs. <?= number_format(
                                                (float)$category['category_total'],
                                                2
                                            ) ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p>No expense records found for this period.</p>

                <?php endif; ?>

            </div>

            <!-- Monthly Financial Report -->
            <div class="content-card">

                <h2>Monthly Financial Report</h2>

                <?php if (count($monthlyData) > 0): ?>

                    <div class="table-responsive">

                        <table class="finance-table">

                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Income</th>
                                    <th>Expenses</th>
                                    <th>Balance</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($monthlyData as $row): ?>

                                    <?php
                                    $monthIncome = (float)$row['monthly_income'];
                                    $monthExpenses = (float)$row['monthly_expenses'];
                                    $monthBalance = $monthIncome - $monthExpenses;
                                    ?>

                                    <tr>

                                        <td>
                                            <?= escape($row['report_month']) ?>
                                        </td>

                                        <td>
                                            Rs. <?= number_format($monthIncome, 2) ?>
                                        </td>

                                        <td>
                                            Rs. <?= number_format($monthExpenses, 2) ?>
                                        </td>

                                        <td>
                                            Rs. <?= number_format($monthBalance, 2) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p>No monthly records available.</p>

                <?php endif; ?>

            </div>

            <!-- Detailed Transaction Report -->
            <div class="content-card">

                <h2>Detailed Transaction Report</h2>

                <?php if (count($transactions) > 0): ?>

                    <div class="table-responsive">

                        <table class="finance-table">

                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Category</th>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($transactions as $transaction): ?>

                                    <tr>

                                        <td>
                                            <?= escape($transaction['transaction_date']) ?>
                                        </td>

                                        <td>
                                            <?= escape($transaction['category_name']) ?>
                                        </td>

                                        <td>
                                            <?= escape(ucfirst($transaction['transaction_type'])) ?>
                                        </td>

                                        <td>
                                            <?= escape($transaction['description'] ?? '-') ?>
                                        </td>

                                        <td>
                                            Rs. <?= number_format(
                                                (float)$transaction['amount'],
                                                2
                                            ) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p>No transactions found for this period.</p>

                <?php endif; ?>

            </div>

        </div>

    </main>

</div>

<script>
const monthlyLabels = <?= json_encode(
    $monthlyLabels,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const monthlyIncome = <?= json_encode($monthlyIncome) ?>;
const monthlyExpenses = <?= json_encode($monthlyExpenses) ?>;

const categoryLabels = <?= json_encode(
    $categoryLabels,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const categoryAmounts = <?= json_encode($categoryAmounts) ?>;

if (document.getElementById('monthlyChart')) {

    new Chart(document.getElementById('monthlyChart'), {
        type: 'bar',

        data: {
            labels: monthlyLabels,

            datasets: [
                {
                    label: 'Income',
                    data: monthlyIncome,
                    backgroundColor: '#16a34a'
                },
                {
                    label: 'Expenses',
                    data: monthlyExpenses,
                    backgroundColor: '#dc2626'
                }
            ]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rs. ' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
}

if (document.getElementById('categoryChart')) {

    new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',

        data: {
            labels: categoryLabels,

            datasets: [{
                label: 'Expenses',
                data: categoryAmounts
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}
</script>

</body>
</html>
