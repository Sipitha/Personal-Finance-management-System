
<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/session.php";
require_once __DIR__ . "/includes/auth_check.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: savings_goals.php");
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

$goalId = filter_var(
    $_POST['goal_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$goalId || $goalId < 1) {
    header("Location: savings_goals.php");
    exit;
}

$delete = $pdo->prepare("
    DELETE FROM savings_goals
    WHERE goal_id = :goal_id
    AND user_id = :user_id
");

$delete->execute([
    'goal_id' => $goalId,
    'user_id' => $userId
]);

header("Location: savings_goals.php?success=deleted");
exit;

?>
