
<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/session.php";
require_once __DIR__ . "/includes/auth_check.php";

$userId = (int)$_SESSION['user_id'];

$message = "";
$error = "";

// Get expense categories belonging to the logged-in user.
$categoryQuery = $pdo->prepare("
    SELECT category_id, category_name
    FROM categories
    WHERE user_id = :user_id
      AND category_type = 'expense'
    ORDER BY category_name ASC
");

$categoryQuery->execute(['user_id' => $userId]);
$categories = $categoryQuery->fetchAll();

// Add a new budget.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !isset($_SESSION['csrf_token']) ||
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $error = "Invalid request. Please try again.";

    } else {

        $categoryId = filter_var(
            $_POST['category_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $amount = trim($_POST['budget_amount'] ?? '');

        $month = filter_var(
            $_POST['budget_month'] ?? '',
            FILTER_VALIDATE_INT
        );

        $year = filter_var(
            $_POST['budget_year'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$categoryId || $categoryId < 1) {

            $error = "Please select a valid expense category.";

        } elseif (
            !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount) ||
            (float)$amount <= 0
        ) {

            $error = "Please enter a valid positive budget amount.";

        } elseif (!$month || $month < 1 || $month > 12) {

            $error = "Please select a valid month.";

        } elseif (
            !$year ||
            $year < 2000 ||
            $year > ((int)date('Y') + 10)
        ) {

            $error = "Please enter a valid budget year.";

        } else {

            // Confirm category ownership and type.
            $checkCategory = $pdo->prepare("
                SELECT category_id
                FROM categories
                WHERE category_id = :category_id
                  AND user_id = :user_id
                  AND category_type = 'expense'
            ");

            $checkCategory->execute([
                'category_id' => $categoryId,
                'user_id' => $userId
            ]);

            if (!$checkCategory->fetch()) {

                $error = "Invalid expense category selected.";

            } else {

                try {

                    $insertBudget = $pdo->prepare("
                        INSERT INTO budgets
                        (
                            user_id,
                            category_id,
                            budget_amount,
                            budget_month,
                            budget_year
                        )
                        VALUES
                        (
                            :user_id,
                            :category_id,
                            :budget_amount,
                            :budget_month,
                            :budget_year
                        )
                    ");

                    $insertBudget->execute([
                        'user_id' => $userId,
                        'category_id' => $categoryId,
                        'budget_amount' => $amount,
                        'budget_month' => $month,
                        'budget_year' => $year
                    ]);

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header("Location: budgets.php?success=added");
                    exit;

                } catch (PDOException $e) {

                    // MySQL error 1062 means duplicate entry.
                    if (
                        $e->getCode() === '23000' &&
                        isset($e->errorInfo[1]) &&
                        (int)$e->errorInfo[1] === 1062
                    ) {

                        $error = "A budget already exists for this category and month.";

                    } else {

                        error_log('Budget insertion error: ' . $e->getMessage());

                        $error = "Unable to save the budget. Please try again.";
                    }
                }
            }
        }
    }
}

// Display success messages.
if (isset($_GET['success'])) {

    if ($_GET['success'] === 'added') {
        $message = "Budget added successfully!";

    } elseif ($_GET['success'] === 'updated') {
        $message = "Budget updated successfully!";

    } elseif ($_GET['success'] === 'deleted') {
        $message = "Budget deleted successfully!";
    }
}

// Get selected month and year.
$selectedMonth = filter_var(
    $_GET['month'] ?? date('n'),
    FILTER_VALIDATE_INT
);

$selectedYear = filter_var(
    $_GET['year'] ?? date('Y'),
    FILTER_VALIDATE_INT
);

// Validate filter values.
if (
    !$selectedMonth ||
    $selectedMonth < 1 ||
    $selectedMonth > 12 ||
    !$selectedYear ||
    $selectedYear < 2000 ||
    $selectedYear > ((int)date('Y') + 10)
) {

    $selectedMonth = (int)date('n');
    $selectedYear = (int)date('Y');
}

// Get budgets and actual expenses.
$budgetQuery = $pdo->prepare("
    SELECT
        b.budget_id,
        b.budget_amount,
        b.budget_month,
        b.budget_year,
        c.category_name,
        COALESCE(SUM(t.amount), 0) AS total_spent
    FROM budgets b
    INNER JOIN categories c
        ON b.category_id = c.category_id
        AND b.user_id = c.user_id
    LEFT JOIN transactions t
        ON t.category_id = b.category_id
        AND t.user_id = b.user_id
        AND t.transaction_type = 'expense'
        AND MONTH(t.transaction_date) = b.budget_month
        AND YEAR(t.transaction_date) = b.budget_year
    WHERE b.user_id = :user_id
      AND b.budget_month = :budget_month
      AND b.budget_year = :budget_year
    GROUP BY
        b.budget_id,
        b.budget_amount,
        b.budget_month,
        b.budget_year,
        c.category_name
    ORDER BY c.category_name ASC
");

$budgetQuery->execute([
    'user_id' => $userId,
    'budget_month' => $selectedMonth,
    'budget_year' => $selectedYear
]);

$budgets = $budgetQuery->fetchAll();

// Calculate totals.
$totalBudget = 0;
$totalSpent = 0;

foreach ($budgets as $budget) {

    $totalBudget += (float)$budget['budget_amount'];
    $totalSpent += (float)$budget['total_spent'];
}

$totalRemaining = $totalBudget - $totalSpent;

$monthName = date(
    'F',
    mktime(0, 0, 0, $selectedMonth, 1)
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Budget Management | Personal Finance</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body class="dashboard-body">

<div class="app-layout">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="dashboard-container page-content">

            <!-- Page Heading -->
            <div class="page-heading">

                <h1>Budget Management</h1>

                <p>Plan and monitor your monthly spending.</p>

            </div>

            <!-- Success Message -->
            <?php if ($message): ?>

                <div class="success-message">
                    <?php echo escape($message); ?>
                </div>

            <?php endif; ?>

            <!-- Error Message -->
            <?php if ($error): ?>

                <div class="error-message">
                    <?php echo escape($error); ?>
                </div>

            <?php endif; ?>

            <!-- Add Budget Form -->
            <section class="content-card">

                <h2>Add New Budget</h2>

                <?php if (empty($categories)): ?>

                    <p>
                        No expense categories are available.
                        Please create an expense category first.
                    </p>

                <?php else: ?>

                    <form method="POST" action="budgets.php">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo escape($_SESSION['csrf_token']); ?>"
                        >

                        <div class="form-group">

                            <label for="category_id">Expense Category</label>

                            <select
                                name="category_id"
                                id="category_id"
                                required
                            >

                                <option value="">Select Category</option>

                                <?php foreach ($categories as $category): ?>

                                    <option value="<?php echo (int)$category['category_id']; ?>">
                                        <?php echo escape($category['category_name']); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="form-group">

                            <label for="budget_amount">Budget Amount (Rs.)</label>

                            <input
                                type="number"
                                name="budget_amount"
                                id="budget_amount"
                                min="0.01"
                                max="9999999999.99"
                                step="0.01"
                                placeholder="Enter budget amount"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label for="budget_month">Budget Month</label>

                            <select
                                name="budget_month"
                                id="budget_month"
                                required
                            >

                                <?php for ($m = 1; $m <= 12; $m++): ?>

                                    <option
                                        value="<?php echo $m; ?>"
                                        <?php echo $m === (int)date('n') ? 'selected' : ''; ?>
                                    >
                                        <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                    </option>

                                <?php endfor; ?>

                            </select>

                        </div>

                        <div class="form-group">

                            <label for="budget_year">Budget Year</label>

                            <input
                                type="number"
                                name="budget_year"
                                id="budget_year"
                                min="2000"
                                max="<?php echo (int)date('Y') + 10; ?>"
                                value="<?php echo date('Y'); ?>"
                                required
                            >

                        </div>

                        <button type="submit" class="btn-primary">
                            Add Budget
                        </button>

                    </form>

                <?php endif; ?>

            </section>

            <!-- Monthly Filter -->
            <section class="content-card">

                <h2>View Monthly Budgets</h2>

                <form method="GET" action="budgets.php">

                    <div class="form-group">

                        <label for="month">Month</label>

                        <select name="month" id="month">

                            <?php for ($m = 1; $m <= 12; $m++): ?>

                                <option
                                    value="<?php echo $m; ?>"
                                    <?php echo $m === (int)$selectedMonth ? 'selected' : ''; ?>
                                >
                                    <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                </option>

                            <?php endfor; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="year">Year</label>

                        <input
                            type="number"
                            name="year"
                            id="year"
                            value="<?php echo (int)$selectedYear; ?>"
                            min="2000"
                            max="<?php echo (int)date('Y') + 10; ?>"
                        >

                    </div>

                    <button type="submit" class="btn-primary">
                        Filter Budgets
                    </button>

                </form>

            </section>

            <!-- Budget Summary -->
            <section class="finance-summary">

                <div class="content-card">

                    <h3>Total Budget</h3>

                    <p>
                        Rs. <?php echo number_format($totalBudget, 2); ?>
                    </p>

                </div>

                <div class="content-card">

                    <h3>Total Spent</h3>

                    <p>
                        Rs. <?php echo number_format($totalSpent, 2); ?>
                    </p>

                </div>

                <div class="content-card">

                    <h3>Remaining</h3>

                    <p>
                        Rs. <?php echo number_format($totalRemaining, 2); ?>
                    </p>

                </div>

            </section>

            <!-- Budget List -->
            <section class="content-card">

                <h2>
                    <?php echo escape($monthName); ?>
                    <?php echo (int)$selectedYear; ?>
                    Budgets
                </h2>

                <?php if (count($budgets) > 0): ?>

                    <div class="table-responsive">

                        <table class="finance-table">

                            <thead>

                                <tr>
                                    <th>Category</th>
                                    <th>Budget</th>
                                    <th>Spent</th>
                                    <th>Remaining</th>
                                    <th>Progress</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($budgets as $budget): ?>

                                    <?php

                                    $budgetAmount = (float)$budget['budget_amount'];
                                    $spent = (float)$budget['total_spent'];
                                    $remaining = $budgetAmount - $spent;

                                    $percentage = $budgetAmount > 0
                                        ? ($spent / $budgetAmount) * 100
                                        : 0;

                                    $progress = min($percentage, 100);

                                    ?>

                                    <tr>

                                        <td>
                                            <?php echo escape($budget['category_name']); ?>
                                        </td>

                                        <td>
                                            Rs. <?php echo number_format($budgetAmount, 2); ?>
                                        </td>

                                        <td>
                                            Rs. <?php echo number_format($spent, 2); ?>
                                        </td>

                                        <td>
                                            Rs. <?php echo number_format($remaining, 2); ?>
                                        </td>

                                        <td>

                                            <div class="budget-progress">

                                                <div
                                                    class="budget-progress-bar"
                                                    style="width: <?php echo $progress; ?>%;"
                                                ></div>

                                            </div>

                                            <?php echo number_format($percentage, 1); ?>%

                                        </td>

                                        <td>

                                            <?php if ($spent > $budgetAmount): ?>

                                                <span class="budget-warning">
                                                    Overspent
                                                </span>

                                            <?php elseif ($percentage >= 80): ?>

                                                <span class="budget-caution">
                                                    Almost Limit
                                                </span>

                                            <?php else: ?>

                                                <span class="budget-safe">
                                                    On Track
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td class="action-cell">

                                            <a
                                                href="edit_budget.php?id=<?php echo (int)$budget['budget_id']; ?>"
                                                class="btn-small btn-edit"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                method="POST"
                                                action="delete_budget.php"
                                                class="inline-form"
                                                onsubmit="return confirm('Delete this budget?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?php echo escape($_SESSION['csrf_token']); ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="budget_id"
                                                    value="<?php echo (int)$budget['budget_id']; ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn-small btn-delete"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p>No budgets found for this month.</p>

                <?php endif; ?>

            </section>

        </div>

    </main>

</div>

</body>
</html>
