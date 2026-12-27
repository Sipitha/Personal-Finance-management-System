
<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/session.php";
require_once __DIR__ . "/includes/auth_check.php";

$userId = (int)$_SESSION['user_id'];

$budgetId = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$budgetId || $budgetId < 1) {
    header("Location: budgets.php");
    exit;
}

// Get the selected user's budget
$query = $pdo->prepare("
    SELECT *
    FROM budgets
    WHERE budget_id = :budget_id
    AND user_id = :user_id
");

$query->execute([
    'budget_id' => $budgetId,
    'user_id' => $userId
]);

$budget = $query->fetch();

if (!$budget) {
    header("Location: budgets.php");
    exit;
}

// Get expense categories
$categoryQuery = $pdo->prepare("
    SELECT category_id, category_name
    FROM categories
    WHERE user_id = :user_id
    AND category_type = 'expense'
    ORDER BY category_name
");

$categoryQuery->execute(['user_id' => $userId]);
$categories = $categoryQuery->fetchAll();

$error = "";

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
            $error = "Please select a valid category.";
        } elseif (
            !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount) ||
            (float)$amount <= 0
        ) {
            $error = "Enter a valid positive budget amount.";
        } elseif (!$month || $month < 1 || $month > 12) {
            $error = "Select a valid month.";
        } elseif (
            !$year ||
            $year < 2000 ||
            $year > ((int)date('Y') + 10)
        ) {
            $error = "Enter a valid year.";
        } else {

            // Check category ownership and type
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
                $error = "Invalid expense category.";
            } else {

                try {

                    $update = $pdo->prepare("
                        UPDATE budgets
                        SET
                            category_id = :category_id,
                            budget_amount = :budget_amount,
                            budget_month = :budget_month,
                            budget_year = :budget_year
                        WHERE budget_id = :budget_id
                        AND user_id = :user_id
                    ");

                    $update->execute([
                        'category_id' => $categoryId,
                        'budget_amount' => $amount,
                        'budget_month' => $month,
                        'budget_year' => $year,
                        'budget_id' => $budgetId,
                        'user_id' => $userId
                    ]);

                    header(
                        "Location: budgets.php?month=" .
                        $month . "&year=" . $year .
                        "&success=updated"
                    );
                    exit;

                } catch (PDOException $e) {

                    if ($e->getCode() === '23000') {
                        $error = "A budget already exists for this category and month.";
                    } else {
                        error_log($e->getMessage());
                        $error = "Unable to update the budget.";
                    }
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Budget | PFMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="page-content">

    <div class="page-heading">
        <h1>Edit Budget</h1>
        <p>Update your monthly spending limit.</p>
    </div>

    <?php if ($error): ?>
        <div class="error-message">
            <?= escape($error) ?>
        </div>
    <?php endif; ?>

    <div class="content-card">

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape($_SESSION['csrf_token']) ?>"
            >

            <div class="form-group">
                <label>Expense Category</label>

                <select name="category_id" required>
                    <?php foreach ($categories as $category): ?>
                        <option
                            value="<?= (int)$category['category_id'] ?>"
                            <?= (int)$category['category_id'] === (int)$budget['category_id'] ? 'selected' : '' ?>
                        >
                            <?= escape($category['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Budget Amount (Rs.)</label>

                <input
                    type="number"
                    name="budget_amount"
                    min="0.01"
                    max="9999999999.99"
                    step="0.01"
                    value="<?= escape($budget['budget_amount']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Budget Month</label>

                <select name="budget_month" required>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option
                            value="<?= $m ?>"
                            <?= $m === (int)$budget['budget_month'] ? 'selected' : '' ?>
                        >
                            <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Budget Year</label>

                <input
                    type="number"
                    name="budget_year"
                    min="2000"
                    max="<?= (int)date('Y') + 10 ?>"
                    value="<?= (int)$budget['budget_year'] ?>"
                    required
                >
            </div>

            <button type="submit" class="btn-primary">
                Update Budget
            </button>

            <a href="budgets.php">Cancel</a>

        </form>

    </div>

</div>

</body>
</html>
