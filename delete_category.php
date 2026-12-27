
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: categories.php');
    exit;
}

// Verify CSRF token.
$token = $_POST['csrf_token'] ?? '';

if (!is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {

    http_response_code(403);
    exit('Invalid delete request.');
}

// Validate category ID.
$id = $_POST['category_id'] ?? '';

if (!ctype_digit((string)$id) || (int)$id <= 0) {

    $_SESSION['error_message'] = 'Invalid category ID.';

    header('Location: categories.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$categoryId = (int)$id;

try {

    $deleteSql = "
        DELETE FROM categories
        WHERE category_id = :category_id
          AND user_id = :user_id
    ";

    $deleteStmt = $pdo->prepare($deleteSql);

    $deleteStmt->execute([
        'category_id' => $categoryId,
        'user_id' => $userId
    ]);

    if ($deleteStmt->rowCount() > 0) {

        $_SESSION['success_message'] =
            'Category deleted successfully!';

    } else {

        $_SESSION['error_message'] =
            'Category not found or already deleted.';
    }

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

} catch (PDOException $e) {

    // A foreign-key constraint may prevent deletion.
    if ($e->getCode() === '23000') {

        $_SESSION['error_message'] =
            'This category is already used in a transaction or budget. '
            . 'You cannot delete it.';

    } else {

        error_log('Category deletion error: ' . $e->getMessage());

        $_SESSION['error_message'] =
            'Unable to delete category. Please try again.';
    }
}

header('Location: categories.php');
exit;

