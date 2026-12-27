
<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/session.php";
require_once __DIR__ . "/includes/auth_check.php";

$userId = (int)$_SESSION['user_id'];
$error = "";
$message = "";

// Validate a date in YYYY-MM-DD format
function validGoalDate($date) {
    if (!is_string($date)) {
        return false;
    }

    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed &&
        $parsed->format('Y-m-d') === $date;
}

// Process forms
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !isset($_SESSION['csrf_token']) ||
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $action = $_POST['action'] ?? '';

        // CREATE A SAVINGS GOAL
        if ($action === 'create_goal') {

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
                !validGoalDate($startDate) ||
                $startDate > date('Y-m-d')
            ) {
                $error = "Enter a valid start date. It cannot be in the future.";
            } elseif (
                $targetDate !== '' &&
                (
                    !validGoalDate($targetDate) ||
                    $targetDate < $startDate
                )
            ) {
                $error = "Target date must be valid and cannot be before the start date.";
            } else {

                $insert = $pdo->prepare("
                    INSERT INTO savings_goals
                    (
                        user_id,
                        goal_name,
                        target_amount,
                        start_date,
                        target_date,
                        goal_status
                    )
                    VALUES
                    (
                        :user_id,
                        :goal_name,
                        :target_amount,
                        :start_date,
                        :target_date,
                        'active'
                    )
                ");

                $insert->execute([
                    'user_id' => $userId,
                    'goal_name' => $goalName,
                    'target_amount' => $targetAmount,
                    'start_date' => $startDate,
                    'target_date' => $targetDate !== '' ? $targetDate : null
                ]);

                header("Location: savings_goals.php?success=created");
                exit;
            }
        }

        // ADD A SAVINGS CONTRIBUTION
        elseif ($action === 'add_contribution') {

            $goalId = filter_var(
                $_POST['goal_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            $amount = trim($_POST['amount'] ?? '');
            $contributionDate = $_POST['contribution_date'] ?? '';
            $note = trim($_POST['note'] ?? '');

            if (!$goalId || $goalId < 1) {
                $error = "Invalid savings goal.";
            } elseif (
                !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount) ||
                (float)$amount <= 0
            ) {
                $error = "Enter a valid positive contribution amount.";
            } elseif (strlen($note) > 255) {
                $error = "The note cannot exceed 255 characters.";
            } elseif (
                !validGoalDate($contributionDate) ||
                $contributionDate > date('Y-m-d')
            ) {
                $error = "Enter a valid contribution date. Future dates are not allowed.";
            } else {

                // Verify goal ownership and start date
                $checkGoal = $pdo->prepare("
                    SELECT goal_id, start_date, goal_status
                    FROM savings_goals
                    WHERE goal_id = :goal_id
                    AND user_id = :user_id
                ");

                $checkGoal->execute([
                    'goal_id' => $goalId,
                    'user_id' => $userId
                ]);

                $goal = $checkGoal->fetch();

                if (!$goal) {
                    $error = "Savings goal not found.";
                } elseif ($contributionDate < $goal['start_date']) {
                    $error = "Contribution date cannot be before the goal start date.";
                } elseif ($goal['goal_status'] === 'paused') {
                    $error = "You cannot add contributions to a paused goal.";
                } elseif ($goal['goal_status'] === 'completed') {
                    $error = "This savings goal is already completed.";
                } else {

                    try {
                        $pdo->beginTransaction();

                        $insertContribution = $pdo->prepare("
                            INSERT INTO savings_contributions
                            (
                                goal_id,
                                user_id,
                                amount,
                                contribution_date,
                                note
                            )
                            VALUES
                            (
                                :goal_id,
                                :user_id,
                                :amount,
                                :contribution_date,
                                :note
                            )
                        ");

                        $insertContribution->execute([
                            'goal_id' => $goalId,
                            'user_id' => $userId,
                            'amount' => $amount,
                            'contribution_date' => $contributionDate,
                            'note' => $note !== '' ? $note : null
                        ]);

                        // Calculate the total saved
                        $totalQuery = $pdo->prepare("
                            SELECT COALESCE(SUM(amount), 0)
                            FROM savings_contributions
                            WHERE goal_id = :goal_id
                            AND user_id = :user_id
                        ");

                        $totalQuery->execute([
                            'goal_id' => $goalId,
                            'user_id' => $userId
                        ]);

                        $totalSaved = (float)$totalQuery->fetchColumn();

                        // Get target amount
                        $targetQuery = $pdo->prepare("
                            SELECT target_amount
                            FROM savings_goals
                            WHERE goal_id = :goal_id
                            AND user_id = :user_id
                        ");

                        $targetQuery->execute([
                            'goal_id' => $goalId,
                            'user_id' => $userId
                        ]);

                        $targetAmount = (float)$targetQuery->fetchColumn();

                        // Update completion status
                        $newStatus = $totalSaved >= $targetAmount
                            ? 'completed'
                            : 'active';

                        $statusUpdate = $pdo->prepare("
                            UPDATE savings_goals
                            SET goal_status = :status
                            WHERE goal_id = :goal_id
                            AND user_id = :user_id
                        ");

                        $statusUpdate->execute([
                            'status' => $newStatus,
                            'goal_id' => $goalId,
                            'user_id' => $userId
                        ]);

                        $pdo->commit();

                        header("Location: savings_goals.php?success=contribution");
                        exit;

                    } catch (PDOException $e) {

                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        error_log($e->getMessage());
                        $error = "Unable to save the contribution. Please try again.";
                    }
                }
            }
        } else {
            $error = "Invalid action.";
        }
    }
}

// Success messages
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'created') {
        $message = "Savings goal created successfully!";
    } elseif ($_GET['success'] === 'contribution') {
        $message = "Savings contribution added successfully!";
    } elseif ($_GET['success'] === 'updated') {
        $message = "Savings goal updated successfully!";
    } elseif ($_GET['success'] === 'deleted') {
        $message = "Savings goal deleted successfully!";
    }
}

// Retrieve all goals and their total contributions
$goalQuery = $pdo->prepare("
    SELECT
        g.goal_id,
        g.goal_name,
        g.target_amount,
        g.start_date,
        g.target_date,
        g.goal_status,
        COALESCE(SUM(sc.amount), 0) AS total_saved
    FROM savings_goals g
    LEFT JOIN savings_contributions sc
        ON sc.goal_id = g.goal_id
        AND sc.user_id = g.user_id
    WHERE g.user_id = :user_id
    GROUP BY
        g.goal_id,
        g.goal_name,
        g.target_amount,
        g.start_date,
        g.target_date,
        g.goal_status
    ORDER BY g.created_at DESC
");

$goalQuery->execute(['user_id' => $userId]);
$goals = $goalQuery->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Savings Goals | PFMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="dashboard-body">

<div class="app-layout">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="dashboard-container page-content">

            <div class="page-heading">
                <h1>Savings Goals</h1>
                <p>Create savings targets and track your financial progress.</p>
            </div>

            <?php if ($message): ?>
                <div class="success-message">
                    <?= escape($message) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="error-message">
                    <?= escape($error) ?>
                </div>
            <?php endif; ?>

            <!-- Create Goal -->
            <div class="content-card">

                <h2>Create New Savings Goal</h2>

                <form method="POST" action="savings_goals.php">

                    <input type="hidden" name="csrf_token"
                        value="<?= escape($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="action" value="create_goal">

                    <div class="form-group">
                        <label for="goal_name">Goal Name</label>
                        <input type="text" name="goal_name" id="goal_name"
                            maxlength="150"
                            placeholder="Example: Buy a Laptop" required>
                    </div>

                    <div class="form-group">
                        <label for="target_amount">Target Amount (Rs.)</label>
                        <input type="number" name="target_amount" id="target_amount"
                            min="0.01" max="9999999999.99" step="0.01"
                            placeholder="Enter target amount" required>
                    </div>

                    <div class="form-group">
                        <label for="start_date">Start Date</label>
                        <input type="date" name="start_date" id="start_date"
                            max="<?= date('Y-m-d') ?>"
                            value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="target_date">Target Date (Optional)</label>
                        <input type="date" name="target_date" id="target_date">
                    </div>

                    <button type="submit" class="btn-primary">
                        Create Goal
                    </button>

                </form>

            </div>

            <!-- Goals List -->
            <div class="content-card">

                <h2>My Savings Goals</h2>

                <?php if (count($goals) > 0): ?>

                    <?php foreach ($goals as $goal): ?>

                        <?php
                        $target = (float)$goal['target_amount'];
                        $saved = (float)$goal['total_saved'];
                        $remaining = max(0, $target - $saved);

                        $percentage = $target > 0
                            ? ($saved / $target) * 100
                            : 0;

                        $progress = min($percentage, 100);

                        $status = $goal['goal_status'];
                        ?>

                        <div class="goal-card">

                            <div class="goal-heading">
                                <h3><?= escape($goal['goal_name']) ?></h3>

                                <?php if ($status === 'completed'): ?>
                                    <span class="goal-completed">Completed</span>
                                <?php elseif ($status === 'paused'): ?>
                                    <span class="goal-paused">Paused</span>
                                <?php else: ?>
                                    <span class="goal-active">Active</span>
                                <?php endif; ?>
                            </div>

                            <div class="goal-amounts">
                                <p>
                                    Target:
                                    <strong>Rs. <?= number_format($target, 2) ?></strong>
                                </p>

                                <p>
                                    Saved:
                                    <strong>Rs. <?= number_format($saved, 2) ?></strong>
                                </p>

                                <p>
                                    Remaining:
                                    <strong>Rs. <?= number_format($remaining, 2) ?></strong>
                                </p>
                            </div>

                            <div class="goal-progress">
                                <div
                                    class="goal-progress-bar"
                                    style="width: <?= $progress ?>%;">
                                </div>
                            </div>

                            <p class="goal-percentage">
                                <?= number_format($percentage, 1) ?>% completed
                            </p>

                            <p class="goal-dates">
                                Start: <?= escape($goal['start_date']) ?>
                                |
                                Target:
                                <?= $goal['target_date']
                                    ? escape($goal['target_date'])
                                    : 'Not specified' ?>
                            </p>

                            <div class="goal-actions">

                                <a
                                    href="edit_savings_goal.php?id=<?= (int)$goal['goal_id'] ?>"
                                    class="btn-small btn-edit">
                                    Edit Goal
                                </a>

                                <form method="POST" action="delete_savings_goal.php"
                                    class="inline-form"
                                    onsubmit="return confirm('Delete this goal and all its contribution records?');">

                                    <input type="hidden" name="csrf_token"
                                        value="<?= escape($_SESSION['csrf_token']) ?>">

                                    <input type="hidden" name="goal_id"
                                        value="<?= (int)$goal['goal_id'] ?>">

                                    <button type="submit" class="btn-small btn-delete">
                                        Delete Goal
                                    </button>
                                </form>

                            </div>

                            <!-- Add Contribution -->
                            <?php if ($status !== 'paused' && $status !== 'completed'): ?>

                                <div class="contribution-form">

                                    <h4>Add Savings Contribution</h4>

                                    <form method="POST" action="savings_goals.php">

                                        <input type="hidden" name="csrf_token"
                                            value="<?= escape($_SESSION['csrf_token']) ?>">

                                        <input type="hidden" name="action"
                                            value="add_contribution">

                                        <input type="hidden" name="goal_id"
                                            value="<?= (int)$goal['goal_id'] ?>">

                                        <div class="form-group">
                                            <label>Amount (Rs.)</label>
                                            <input type="number" name="amount"
                                                min="0.01" max="9999999999.99"
                                                step="0.01" required>
                                        </div>

                                        <div class="form-group">
                                            <label>Contribution Date</label>
                                            <input type="date" name="contribution_date"
                                                min="<?= escape($goal['start_date']) ?>"
                                                max="<?= date('Y-m-d') ?>"
                                                value="<?= date('Y-m-d') ?>" required>
                                        </div>

                                        <div class="form-group">
                                            <label>Note (Optional)</label>
                                            <input type="text" name="note"
                                                maxlength="255"
                                                placeholder="Example: Monthly savings">
                                        </div>

                                        <button type="submit" class="btn-primary">
                                            Add Contribution
                                        </button>

                                    </form>

                                </div>

                            <?php endif; ?>

                            <!-- Contribution History -->
                            <div class="contribution-history">

                                <h4>Contribution History</h4>

                                <?php
                                $historyQuery = $pdo->prepare("
                                    SELECT amount, contribution_date, note
                                    FROM savings_contributions
                                    WHERE goal_id = :goal_id
                                    AND user_id = :user_id
                                    ORDER BY contribution_date DESC, contribution_id DESC
                                ");

                                $historyQuery->execute([
                                    'goal_id' => $goal['goal_id'],
                                    'user_id' => $userId
                                ]);

                                $history = $historyQuery->fetchAll();
                                ?>

                                <?php if (count($history) > 0): ?>

                                    <div class="table-responsive">
                                        <table class="finance-table">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Amount</th>
                                                    <th>Note</th>
                                                </tr>
                                            </thead>

                                            <tbody>
                                                <?php foreach ($history as $item): ?>
                                                    <tr>
                                                        <td><?= escape($item['contribution_date']) ?></td>
                                                        <td>Rs. <?= number_format((float)$item['amount'], 2) ?></td>
                                                        <td><?= escape($item['note'] ?? '-') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>

                                <?php else: ?>
                                    <p>No contributions recorded yet.</p>
                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>You have not created any savings goals yet.</p>

                <?php endif; ?>

            </div>

        </div>

    </main>

</div>

</body>
</html>
