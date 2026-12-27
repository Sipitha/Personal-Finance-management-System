
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/auth_check.php';

$userId = (int) $_SESSION['user_id'];

$errors = [];
$success = '';

$amount = '';
$categoryId = '';
$description = '';
$transactionDate = date('Y-m-d');

// Display flash messages.
if (!empty($_SESSION['success_message'])) {
    $success = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (!empty($_SESSION['error_message'])) {
    $errors[] = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Get this user's income categories.
$categorySql = "
    SELECT category_id, category_name
    FROM categories
    WHERE user_id = :user_id
      AND category_type = 'income'
    ORDER BY category_name
";

$categoryStmt = $pdo->prepare($categorySql);
$categoryStmt->execute(['user_id' => $userId]);
$categories = $categoryStmt->fetchAll();

// Handle Add Income form.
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
            !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount) ||
            (float)$amount <= 0
        ) {
            $errors[] = 'Enter a valid amount greater than zero.';
        }

        // Validate category.
        if (!ctype_digit((string)$categoryId)) {

            $errors[] = 'Please select a valid income category.';

        } else {

            $categoryCheckSql = "
                SELECT category_id
                FROM categories
                WHERE category_id = :category_id
                  AND user_id = :user_id
                  AND category_type = 'income'
                LIMIT 1
            ";

            $categoryCheck = $pdo->prepare($categoryCheckSql);

            $categoryCheck->execute([
                'category_id' => $categoryId,
                'user_id' => $userId
            ]);

            if (!$categoryCheck->fetch()) {
                $errors[] = 'The selected income category is invalid.';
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
            $errors[] = 'Please enter a valid transaction date.';

        } elseif ($transactionDate > date('Y-m-d')) {
            $errors[] = 'Income date cannot be in the future.';
        }

        // Validate description.
        if (strlen($description) > 255) {
            $errors[] = 'Description must not exceed 255 characters.';
        }

        // Insert income.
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
                        'income',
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
                    'Income record added successfully!';

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: income.php');
                exit;

            } catch (PDOException $e) {

                error_log('Income insertion error: ' . $e->getMessage());

                $errors[] = 'Unable to save income. Please try again.';
            }
        }
    }
}

// Get income records.
$incomeSql = "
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
      AND t.transaction_type = 'income'
    ORDER BY t.transaction_date DESC, t.transaction_id DESC
";

$incomeStmt = $pdo->prepare($incomeSql);
$incomeStmt->execute(['user_id' => $userId]);
$incomeRecords = $incomeStmt->fetchAll();

// Calculate total income.
$totalIncome = 0;

foreach ($incomeRecords as $record) {
    $totalIncome += (float)$record['amount'];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Income Management | Personal Finance</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="dashboard-body">

<div class="app-layout">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="dashboard-container page-content">

            <div class="page-heading">
                <h1>Income Management</h1>
                <p>Add, view, edit and manage your income records.</p>
            </div>

            <?php if ($success !== ''): ?>
                <div class="success-message">
                    <?php echo escape($success); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="error-message">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo escape($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Total Income -->
            <section class="finance-summary">

                <h2>Total Income</h2>

                <p class="income-total">
                    Rs. <?php echo number_format($totalIncome, 2); ?>
                </p>

                <p>All recorded income</p>

            </section>

            <!-- Add Income -->
            <section class="content-card">

                <h2>Add New Income</h2>

                <?php if (empty($categories)): ?>

                    <p>
                        No income categories are available.
                        Please check your categories table.
                    </p>

                <?php else: ?>

                    <form method="POST" action="income.php">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo escape($_SESSION['csrf_token']); ?>"
                        >

                        <div class="form-group">

                            <label for="amount">Income Amount (Rs.)</label>

                            <input
                                type="number"
                                id="amount"
                                name="amount"
                                min="0.01"
                                max="9999999999.99"
                                step="0.01"
                                value="<?php echo escape($amount); ?>"
                                placeholder="Example: 50000.00"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label for="category_id">Income Category</label>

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

                            <label for="transaction_date">Income Date</label>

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
                                placeholder="Example: December salary"
                            ><?php echo escape($description); ?></textarea>

                        </div>

                        <button type="submit" class="btn btn-primary">
                            Add Income
                        </button>

                    </form>

                <?php endif; ?>

            </section>

            <!-- Income History -->
            <section class="content-card">

                <h2>Income History</h2>

                <?php if (empty($incomeRecords)): ?>

                    <p>No income records found. Add your first income above.</p>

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

                                <?php foreach ($incomeRecords as $record): ?>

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

                                        <td class="income-text">
                                            <?php echo number_format(
                                                (float)$record['amount'],
                                                2
                                            ); ?>
                                        </td>

                                        <td class="action-cell">

                                            <a
                                                href="edit_income.php?id=<?php echo (int)$record['transaction_id']; ?>"
                                                class="btn-small btn-edit"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                method="POST"
                                                action="delete_income.php"
                                                class="inline-form"
                                                onsubmit="return confirm('Are you sure you want to delete this income record?');"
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
