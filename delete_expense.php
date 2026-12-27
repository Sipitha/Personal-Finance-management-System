
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/auth_check.php';

// Accept POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: expense.php');
    exit;
}

// Verify CSRF token.
$token = $_POST['csrf_token'] ?? '';

if (!is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {

    http_response_code(403);
    exit('Invalid delete request.');
}

// Validate transaction ID.
$id = $_POST['transaction_id'] ?? '';

if (!ctype_digit((string)$id) || (int)$id <= 0) {

    $_SESSION['error_message'] = 'Invalid expense record.';

    header('Location: expense.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$transactionId = (int)$id;

try {

    $deleteSql = "
        DELETE FROM transactions
        WHERE transaction_id = :transaction_id
          AND user_id = :user_id
          AND transaction_type = 'expense'
    ";

    $deleteStmt = $pdo->prepare($deleteSql);

    $deleteStmt->execute([
        'transaction_id' => $transactionId,
        'user_id' => $userId
    ]);

    if ($deleteStmt->rowCount() > 0) {

        $_SESSION['success_message'] =
            'Expense record deleted successfully!';

    } else {

        $_SESSION['error_message'] =
            'Expense record not found or already deleted.';
    }

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

} catch (PDOException $e) {

    error_log('Expense deletion error: ' . $e->getMessage());

    $_SESSION['error_message'] =
        'Unable to delete expense. Please try again.';
}

header('Location: expense.php');
exit;

