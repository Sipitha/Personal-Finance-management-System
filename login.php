
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';

$error = '';
$email = '';

// Process login form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token.
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid form submission. Please try again.';
    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {

            $error = 'Please enter a valid email and password.';

        } else {

            try {

                // Find the account using the email address.
                $sql = "
                    SELECT user_id, full_name, email, password
                    FROM users
                    WHERE email = :email
                    LIMIT 1
                ";

                $stmt = $pdo->prepare($sql);
                $stmt->execute(['email' => $email]);

                $user = $stmt->fetch();

                // Verify the submitted password.
                if ($user && password_verify($password, $user['password'])) {

                    // Create a new session ID after login.
                    session_regenerate_id(true);

                    // Store user information in the session.
                    $_SESSION['user_id'] = (int)$user['user_id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['user_email'] = $user['email'];

                    // Generate a fresh CSRF token.
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    // Redirect to the protected dashboard.
                    header('Location: dashboard.php');
                    exit;

                } else {

                    // Use a general message to avoid revealing account existence.
                    $error = 'Invalid email address or password.';
                }

            } catch (PDOException $e) {

                error_log('Login error: ' . $e->getMessage());
                $error = 'Something went wrong. Please try again.';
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
    <title>Login | Personal Finance</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container nav-content">
        <a href="index.php" class="logo">Personal<span>Finance</span></a>
        <a href="register.php" class="nav-link">Create Account</a>
    </div>
</nav>

<main class="auth-container">

    <div class="auth-card">

        <h1>Login to Your Account</h1>

        <p>Welcome back! Enter your account details.</p>

        <?php if (!empty($_SESSION['success_message'])): ?>
            <div class="success-message">
                <?php
                echo escape($_SESSION['success_message']);
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="error-message">
                <p><?php echo escape($error); ?></p>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo escape($_SESSION['csrf_token']); ?>"
            >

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
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-full">
                Login
            </button>

        </form>

        <p class="auth-footer">
            Don't have an account?
            <a href="register.php">Create an account</a>
        </p>

    </div>

</main>

</body>
</html>
