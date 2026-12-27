
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/auth_check.php';

$userId = (int)$_SESSION['user_id'];

$errors = [];

// Get transaction ID from URL.
$id = $_GET['id'] ?? '';

if (!ctype_digit((string)$id) || (int)$id <= 0) {
    http_response_code(400);
    exit('Invalid income record ID.');
}

$transactionId = (int)$id;

// Load the income record belonging to this user.
$recordSql = "
    SELECT transaction_id, category_id, amount, description,
           transaction_date
    FROM transactions
    WHERE transaction_id = :transaction_id
      AND user_id = :user_id
      AND transaction_type = 'income'
    LIMIT 1
";

$recordStmt = $pdo->prepare($recordSql);

$recordStmt->execute([
    'transaction_id' => $transactionId,
    'user_id' => $userId
]);

$record = $recordStmt->fetch();

if (!$record) {
    http_response_code(404);
    exit('Income record not found.');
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

// Default form values.
$amount = $record['amount'];
$categoryId = (string)$record['category_id'];
$description = $record['description'] ?? '';
$transactionDate = $record['transaction_date'];

// Process update.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $errors[] = 'Invalid form submission. Please try again.';

    } else {

        $amount = trim($_POST['amount'] ?? '');
        $categoryId = $_POST['category_id'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $transactionDate = trim($_POST['transaction_date'] ?? '');

        // Validate amount.
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount)
            || (float)$amount <= 0) {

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
            && ($dateErrors === false ||
                ($dateErrors['warning_count'] === 0 &&
                 $dateErrors['error_count'] === 0));

        if (!$validDate) {

            $errors[] = 'Please enter a valid transaction date.';

        } elseif ($transactionDate > date('Y-m-d')) {

            $errors[] = 'Income date cannot be in the future.';
        }

        // Validate description.
        if (strlen($description) > 255) {
            $errors[] = 'Description must not exceed 255 characters.';
        }

        if (empty($errors)) {

            try {

                $updateSql = "
                    UPDATE transactions
                    SET
                        category_id = :category_id,
                        amount = :amount,
                        description = :description,
                        transaction_date = :transaction_date
                    WHERE transaction_id = :transaction_id
                      AND user_id = :user_id
                      AND transaction_type = 'income'
                ";

                $updateStmt = $pdo->prepare($updateSql);

                $updateStmt->execute([
                    'category_id' => (int)$categoryId,
                    'amount' => $amount,
                    'description' => $description !== ''
                        ? $description
                        : null,
                    'transaction_date' => $transactionDate,
                    'transaction_id' => $transactionId,
                    'user_id' => $userId
                ]);

                $_SESSION['success_message'] =
                    'Income record updated successfully!';

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: income.php');
                exit;

            } catch (PDOException $e) {

                error_log('Income update error: ' . $e->getMessage());

                $errors[] = 'Unable to update income. Please try again.';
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

    <title>Edit Income | Personal Finance</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<nav class="navbar">
    <div class="container nav-content">

        <a href="dashboard.php" class="logo">
            Personal<span>Finance</span>
        </a>

        <a href="income.php" class="nav-link">Back to Income</a>

    </div>
</nav>

<main class="container page-content">

    <section class="content-card">

        <h1>Edit Income Record</h1>

        <p>Update your income details below.</p>

        <?php if (!empty($errors)): ?>

            <div class="error-message">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo escape($error); ?></p>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="edit_income.php?id=<?php
            echo $transactionId;
        ?>">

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
                    required
                >

            </div>

            <div class="form-group">

                <label for="category_id">Income Category</label>

                <select id="category_id" name="category_id" required>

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
                ><?php echo escape($description); ?></textarea>

            </div>

            <button type="submit" class="btn btn-primary">
                Update Income
            </button>

            <a href="income.php" class="btn-small btn-edit">
                Cancel
            </a>

        </form>

    </section>

</main>

</body>
</html>
