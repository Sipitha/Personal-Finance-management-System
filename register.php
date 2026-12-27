
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';

$errors = [];

$fullName = '';
$email = '';

// Process the registration form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token.
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    // Get form values.
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate full name.
    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    } elseif (strlen($fullName) > 100) {
        $errors[] = 'Full name must not exceed 100 characters.';
    }

    // Validate email.
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (strlen($email) > 150) {
        $errors[] = 'Email must not exceed 150 characters.';
    }

    // Validate password.
    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    // Check password confirmation.
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    // Continue if there are no validation errors.
    if (empty($errors)) {

        try {

            // Check whether the email already exists.
            $checkSql = "SELECT user_id FROM users WHERE email = :email";

            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute(['email' => $email]);

            if ($checkStmt->fetch()) {

                $errors[] = 'This email address is already registered.';

            } else {

                // Hash the password before saving.
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Start a database transaction.
                $pdo->beginTransaction();

                // Insert the new user.
                $insertSql = "
                    INSERT INTO users (full_name, email, password)
                    VALUES (:full_name, :email, :password)
                ";

                $insertStmt = $pdo->prepare($insertSql);

                $insertStmt->execute([
                    'full_name' => $fullName,
                    'email' => $email,
                    'password' => $hashedPassword
                ]);

                // Get the newly created user's ID.
                $userId = (int)$pdo->lastInsertId();

                // Default income categories.
                $incomeCategories = [
                    'Salary',
                    'Freelance',
                    'Business',
                    'Investments',
                    'Other Income'
                ];

                // Default expense categories.
                $expenseCategories = [
                    'Food',
                    'Transport',
                    'Education',
                    'Bills',
                    'Shopping',
                    'Healthcare',
                    'Entertainment',
                    'Other Expenses'
                ];

                // Prepare category insertion query.
                $categorySql = "
                    INSERT INTO categories
                    (user_id, category_name, category_type)
                    VALUES (:user_id, :category_name, :category_type)
                ";

                $categoryStmt = $pdo->prepare($categorySql);

                // Insert income categories.
                foreach ($incomeCategories as $category) {
                    $categoryStmt->execute([
                        'user_id' => $userId,
                        'category_name' => $category,
                        'category_type' => 'income'
                    ]);
                }

                // Insert expense categories.
                foreach ($expenseCategories as $category) {
                    $categoryStmt->execute([
                        'user_id' => $userId,
                        'category_name' => $category,
                        'category_type' => 'expense'
                    ]);
                }

                // Save all changes together.
                $pdo->commit();

                // Show success message on login page.
                $_SESSION['success_message'] =
                    'Registration successful! Please log in.';

                // Refresh the CSRF token.
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: login.php');
                exit;
            }

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Registration error: ' . $e->getMessage());
            $errors[] = 'Something went wrong. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Personal Finance</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container nav-content">
        <a href="index.php" class="logo">Personal<span>Finance</span></a>
        <a href="login.php" class="nav-link">Login</a>
    </div>
</nav>

<main class="auth-container">

    <div class="auth-card">

        <h1>Create Your Account</h1>

        <p>Start managing your personal finances today.</p>

        <?php if (!empty($errors)): ?>
            <div class="error-message">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo escape($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo escape($_SESSION['csrf_token']); ?>"
            >

            <div class="form-group">
                <label for="full_name">Full Name</label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    maxlength="100"
                    value="<?php echo escape($fullName); ?>"
                    autocomplete="name"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="150"
                    value="<?php echo escape($email); ?>"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-full">
                Create Account
            </button>

        </form>

        <p class="auth-footer">
            Already have an account?
            <a href="login.php">Login here</a>
        </p>

    </div>

</main>

</body>
</html>
