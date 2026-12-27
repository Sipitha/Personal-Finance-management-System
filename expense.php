
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/auth_check.php';

$userId = (int)$_SESSION['user_id'];

$errors = [];
$success = '';

$amount = '';
$categoryId = '';
$description = '';
$transactionDate = date('Y-m-d');

// Display success message.
if (!empty($_SESSION['success_message'])) {
    $success = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// Display error message.
if (!empty($_SESSION['error_message'])) {
    $errors[] = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Get this user's expense categories.
$categorySql = "
    SELECT category_id, category_name
    FROM categories
    WHERE user_id = :user_id
      AND category_type = 'expense'
    ORDER BY category_name
";

$categoryStmt = $pdo->prepare($categorySql);
$categoryStmt->execute(['user_id' => $userId]);

$categories = $categoryStmt->fetchAll();

// Process Add Expense form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !isset($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {

        $errors[] = 'Invalid form submission. Please try again.';

    } else {

        $amount = trim($_POST['amount'] ?? '');
        $categoryId = $_POST['category_id'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $transactionDate = trim($_POST['transaction_date'] ?? '');

        // Validate amount.
        if (
            !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount)
            || (float)$amount <= 0
        ) {
            $errors[] = 'Enter a valid expense amount greater than zero.';
        }

        // Validate expense category.
        if (!ctype_digit((string)$categoryId)) {

            $errors[] = 'Please select a valid expense category.';

        } else {

            $categoryCheckSql = "
                SELECT category_id
                FROM categories
                WHERE category_id = :category_id
                  AND user_id = :user_id
                  AND category_type = 'expense'
                LIMIT 1
            ";

            $categoryCheck = $pdo->prepare($categoryCheckSql);

            $categoryCheck->execute([
                'category_id' => $categoryId,
                'user_id' => $userId
            ]);

            if (!$categoryCheck->fetch()) {
                $errors[] = 'The selected expense category is invalid.';
            }
        }

        // Validate date.
        $dateObject = DateTime::createFromFormat(
            '!Y-m-d',
            $transactionDate
        );

        $dateErrors = DateTime::getLastErrors();

        $validDate = $dateObject !== false
            && $dateObject->format('Y-m-d') === $transactionDate
            && (
                $dateErrors === false ||
                (
                    $dateErrors['warning_count'] === 0 &&
                    $dateErrors['error_count'] === 0
                )
            );

        if (!$validDate) {

            $errors[] = 'Please enter a valid expense date.';

        } elseif ($transactionDate > date('Y-m-d')) {

            $errors[] = 'Expense date cannot be in the future.';
        }

        // Validate description.
        if (strlen($description) > 255) {
            $errors[] = 'Description must not exceed 255 characters.';
        }

        // Insert expense.
        if (empty($errors)) {

            try {

                $insertSql = "
                    INSERT INTO transactions
                    (
                        user_id,
                        category_id,
                        transaction_type,
                        amount,
                        description,
                        transaction_date
                    )
                    VALUES
                    (
                        :user_id,
                        :category_id,
                        'expense',
                        :amount,
                        :description,
                        :transaction_date
                    )
                ";

                $insertStmt = $pdo->prepare($insertSql);

                $insertStmt->execute([
                    'user_id' => $userId,
                    'category_id' => (int)$categoryId,
                    'amount' => $amount,
                    'description' => $description !== ''
                        ? $description
                        : null,
                    'transaction_date' => $transactionDate
                ]);

                $_SESSION['success_message'] =
                    'Expense record added successfully!';

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: expense.php');
                exit;

            } catch (PDOException $e) {

                error_log('Expense insertion error: ' . $e->getMessage());

                $errors[] = 'Unable to save expense. Please try again.';
            }
        }
    }
}

// Retrieve this user's expense records.
$expenseSql = "
    SELECT
        t.transaction_id,
        t.amount,
        t.description,
        t.transaction_date,
        c.category_name
    FROM transactions t
    INNER JOIN categories c
        ON t.category_id = c.category_id
       AND t.user_id = c.user_id
    WHERE t.user_id = :user_id
      AND t.transaction_type = 'expense'
    ORDER BY t.transaction_date DESC, t.transaction_id DESC
";

$expenseStmt = $pdo->prepare($expenseSql);
$expenseStmt->execute(['user_id' => $userId]);

$expenseRecords = $expenseStmt->fetchAll();

// Calculate total expenses.
$totalExpenses = 0;

foreach ($expenseRecords as $record) {
    $totalExpenses += (float)$record['amount'];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Expense Management | Personal Finance</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="dashboard-body">

<div class="app-layout">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="dashboard-container page-content">

            <!-- Page Heading -->
            <div class="page-heading">

                <h1>Expense Management</h1>

                <p>
                    Track and manage your daily expenses.
                </p>

            </div>

            <!-- Success Message -->
            <?php if ($success !== ''): ?>

                <div class="success-message">
                    <?php echo escape($success); ?>
                </div>

            <?php endif; ?>

            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>

                <div class="error-message">

                    <?php foreach ($errors as $error): ?>

                        <p><?php echo escape($error); ?></p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <!-- Total Expenses -->
            <section class="finance-summary">

                <h2>Total Expenses</h2>

                <p class="expense-total">
                    Rs. <?php echo number_format($totalExpenses, 2); ?>
                </p>

                <p>All recorded expenses</p>

            </section>

            <!-- Add New Expense -->
            <section class="content-card">

                <h2>Add New Expense</h2>

                <?php if (empty($categories)): ?>

                    <p>No expense categories are available.</p>

                <?php else: ?>

                    <form method="POST" action="expense.php">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo escape($_SESSION['csrf_token']); ?>"
                        >

                        <div class="form-group">

                            <label for="amount">Expense Amount (Rs.)</label>

                            <input
                                type="number"
                                id="amount"
                                name="amount"
                                min="0.01"
                                max="9999999999.99"
                                step="0.01"
                                value="<?php echo escape($amount); ?>"
                                placeholder="Example: 2500.00"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label for="category_id">Expense Category</label>

                            <select
                                id="category_id"
                                name="category_id"
                                required
                            >

                                <option value="">Select a category</option>

                                <?php foreach ($categories as $category): ?>

                                    <option
                                        value="<?php echo (int)$category['category_id']; ?>"
                                        <?php echo (string)$categoryId ===
                                            (string)$category['category_id']
                                            ? 'selected'
                                            : ''; ?>
                                    >
                                        <?php echo escape($category['category_name']); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="form-group">

                            <label for="transaction_date">Expense Date</label>

                            <input
                                type="date"
                                id="transaction_date"
                                name="transaction_date"
                                max="<?php echo date('Y-m-d'); ?>"
                                value="<?php echo escape($transactionDate); ?>"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label for="description">Description</label>

                            <textarea
                                id="description"
                                name="description"
                                maxlength="255"
                                placeholder="Example: Monthly grocery shopping"
                            ><?php echo escape($description); ?></textarea>

                        </div>

                        <button type="submit" class="btn btn-primary">
                            Add Expense
                        </button>

                    </form>

                <?php endif; ?>

            </section>

            <!-- Expense History -->
            <section class="content-card">

                <h2>Expense History</h2>

                <?php if (empty($expenseRecords)): ?>

                    <p>
                        No expense records found.
                        Add your first expense above.
                    </p>

                <?php else: ?>

                    <div class="table-wrapper">

                        <table class="finance-table">

                            <thead>

                                <tr>
                                    <th>Date</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Amount (Rs.)</th>
                                    <th>Actions</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($expenseRecords as $record): ?>

                                    <tr>

                                        <td>
                                            <?php echo escape($record['transaction_date']); ?>
                                        </td>

                                        <td>
                                            <?php echo escape($record['category_name']); ?>
                                        </td>

                                        <td>
                                            <?php echo escape(
                                                $record['description'] ?: '-'
                                            ); ?>
                                        </td>

                                        <td class="expense-text">
                                            <?php echo number_format(
                                                (float)$record['amount'],
                                                2
                                            ); ?>
                                        </td>

                                        <td class="action-cell">

                                            <a
                                                href="edit_expense.php?id=<?php echo (int)$record['transaction_id']; ?>"
                                                class="btn-small btn-edit"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                method="POST"
                                                action="delete_expense.php"
                                                class="inline-form"
                                                onsubmit="return confirm('Are you sure you want to delete this expense record?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?php echo escape($_SESSION['csrf_token']); ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="transaction_id"
                                                    value="<?php echo (int)$record['transaction_id']; ?>"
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

                <?php endif; ?>

            </section>

        </div>

    </main>

</div>

</body>
</html>
