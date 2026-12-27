
<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/session.php";
require_once __DIR__ . "/includes/auth_check.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: budgets.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];

$token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    die("Invalid request. Please go back and try again.");
}

$budgetId = filter_var(
    $_POST['budget_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$budgetId || $budgetId < 1) {
    header("Location: budgets.php");
    exit;
}

$delete = $pdo->prepare("
    DELETE FROM budgets
    WHERE budget_id = :budget_id
    AND user_id = :user_id
");

$delete->execute([
    'budget_id' => $budgetId,
    'user_id' => $userId
]);

header("Location: budgets.php?success=deleted");
exit;

?>
