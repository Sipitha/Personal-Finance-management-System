
<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/session.php";
require_once __DIR__ . "/includes/auth_check.php";

$userId = (int)$_SESSION['user_id'];

function validEditDate($date) {
    if (!is_string($date)) {
        return false;
    }

    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

$goalId = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if (!$goalId || $goalId < 1) {
    header("Location: savings_goals.php");
    exit;
}

$query = $pdo->prepare("
    SELECT *
    FROM savings_goals
    WHERE goal_id = :goal_id
    AND user_id = :user_id
");

$query->execute([
    'goal_id' => $goalId,
    'user_id' => $userId
]);

$goal = $query->fetch();

if (!$goal) {
    header("Location: savings_goals.php");
    exit;
}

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

        $goalName = trim($_POST['goal_name'] ?? '');
        $targetAmount = trim($_POST['target_amount'] ?? '');
        $startDate = $_POST['start_date'] ?? '';
        $targetDate = $_POST['target_date'] ?? '';

        if ($goalName === '' || strlen($goalName) > 150) {
            $error = "Enter a goal name (maximum 150 characters).";
        } elseif (
            !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $targetAmount) ||
            (float)$targetAmount <= 0
        ) {
            $error = "Enter a valid positive target amount.";
        } elseif (
            !validEditDate($startDate) ||
            $startDate > date('Y-m-d')
        ) {
            $error = "Enter a valid start date. It cannot be in the future.";
        } elseif (
            $targetDate !== '' &&
            (
                !validEditDate($targetDate) ||
                $targetDate < $startDate
            )
        ) {
            $error = "Target date cannot be before the start date.";
        } else {

            // Do not allow a start date after an existing contribution
            $contributionCheck = $pdo->prepare("
                SELECT MIN(contribution_date)
                FROM savings_contributions
                WHERE goal_id = :goal_id
                AND user_id = :user_id
            ");

            $contributionCheck->execute([
                'goal_id' => $goalId,
                'user_id' => $userId
            ]);

            $firstContributionDate = $contributionCheck->fetchColumn();

            if (
                $firstContributionDate &&
                $startDate > $firstContributionDate
            ) {
                $error = "Start date cannot be later than an existing contribution date.";
            } else {

                // Recalculate goal status using existing contributions
                $savedQuery = $pdo->prepare("
                    SELECT COALESCE(SUM(amount), 0)
                    FROM savings_contributions
                    WHERE goal_id = :goal_id
                    AND user_id = :user_id
                ");

                $savedQuery->execute([
                    'goal_id' => $goalId,
                    'user_id' => $userId
                ]);

                $totalSaved = (float)$savedQuery->fetchColumn();

                $newStatus = $totalSaved >= (float)$targetAmount
                    ? 'completed'
                    : 'active';

                $update = $pdo->prepare("
                    UPDATE savings_goals
                    SET
                        goal_name = :goal_name,
                        target_amount = :target_amount,
                        start_date = :start_date,
                        target_date = :target_date,
                        goal_status = :goal_status
                    WHERE goal_id = :goal_id
                    AND user_id = :user_id
                ");

                $update->execute([
                    'goal_name' => $goalName,
                    'target_amount' => $targetAmount,
                    'start_date' => $startDate,
                    'target_date' => $targetDate !== '' ? $targetDate : null,
                    'goal_status' => $newStatus,
                    'goal_id' => $goalId,
                    'user_id' => $userId
                ]);

                header("Location: savings_goals.php?success=updated");
                exit;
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
    <title>Edit Savings Goal | PFMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="page-content">

    <div class="page-heading">
        <h1>Edit Savings Goal</h1>
        <p>Update your savings target.</p>
    </div>

    <?php if ($error): ?>
        <div class="error-message">
            <?= escape($error) ?>
        </div>
    <?php endif; ?>

    <div class="content-card">

        <form method="POST">

            <input type="hidden" name="csrf_token"
                value="<?= escape($_SESSION['csrf_token']) ?>">

            <div class="form-group">
                <label>Goal Name</label>
                <input type="text" name="goal_name" maxlength="150"
                    value="<?= escape($goal['goal_name']) ?>" required>
            </div>

            <div class="form-group">
                <label>Target Amount (Rs.)</label>
                <input type="number" name="target_amount"
                    min="0.01" max="9999999999.99" step="0.01"
                    value="<?= escape($goal['target_amount']) ?>" required>
            </div>

            <div class="form-group">
                <label>Start Date</label>
                <input type="date" name="start_date"
                    max="<?= date('Y-m-d') ?>"
                    value="<?= escape($goal['start_date']) ?>" required>
            </div>

            <div class="form-group">
                <label>Target Date (Optional)</label>
                <input type="date" name="target_date"
                    value="<?= escape($goal['target_date'] ?? '') ?>">
            </div>

            <button type="submit" class="btn-primary">
                Update Goal
            </button>

            <a href="savings_goals.php">Cancel</a>

        </form>

    </div>

</div>

</body>
</html>
