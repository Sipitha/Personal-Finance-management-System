
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/auth_check.php';

$userId = (int)$_SESSION['user_id'];

$errors = [];
$success = '';

// Display flash messages.
if (!empty($_SESSION['success_message'])) {
    $success = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (!empty($_SESSION['error_message'])) {
    $errors[] = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Process Add Category form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !isset($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {

        $errors[] = 'Invalid form submission. Please try again.';

    } else {

        $categoryName = trim($_POST['category_name'] ?? '');
        $categoryType = $_POST['category_type'] ?? '';

        // Validate category name.
        if ($categoryName === '') {
            $errors[] = 'Category name is required.';
        } elseif (strlen($categoryName) > 100) {
            $errors[] = 'Category name must not exceed 100 characters.';
        }

        // Validate category type.
        if (!in_array($categoryType, ['income', 'expense'], true)) {
            $errors[] = 'Please select a valid category type.';
        }

        if (empty($errors)) {

            try {

                $insertSql = "
                    INSERT INTO categories
                    (user_id, category_name, category_type)
                    VALUES
                    (:user_id, :category_name, :category_type)
                ";

                $insertStmt = $pdo->prepare($insertSql);

                $insertStmt->execute([
                    'user_id' => $userId,
                    'category_name' => $categoryName,
                    'category_type' => $categoryType
                ]);

                $_SESSION['success_message'] =
                    'Category added successfully!';

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: categories.php');
                exit;

            } catch (PDOException $e) {

                // MySQL duplicate entry error.
                if (
                    $e->getCode() === '23000' &&
                    isset($e->errorInfo[1]) &&
                    (int)$e->errorInfo[1] === 1062
                ) {

                    $errors[] =
                        'This category already exists for the selected type.';

                } else {

                    error_log('Category insertion error: ' . $e->getMessage());

                    $errors[] =
                        'Unable to add category. Please try again.';
                }
            }
        }
    }
}

// Retrieve all categories belonging to this user.
$categorySql = "
    SELECT
        category_id,
        category_name,
        category_type,
        created_at
    FROM categories
    WHERE user_id = :user_id
    ORDER BY category_type, category_name
";

$categoryStmt = $pdo->prepare($categorySql);
$categoryStmt->execute(['user_id' => $userId]);

$categories = $categoryStmt->fetchAll();

// Separate income and expense categories.
$incomeCategories = [];
$expenseCategories = [];

foreach ($categories as $category) {

    if ($category['category_type'] === 'income') {
        $incomeCategories[] = $category;
    } else {
        $expenseCategories[] = $category;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Category Management | Personal Finance</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body class="dashboard-body">

<div class="app-layout">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="dashboard-container page-content">

            <!-- Page Heading -->
            <div class="page-heading">

                <h1>Category Management</h1>

                <p>
                    Organize your income and expense categories.
                </p>

            </div>

            <!-- Success Message -->
            <?php if ($success !== ''): ?>

                <div class="success-message">
                    <?php echo escape($success); ?>
                </div>

            <?php endif; ?>

            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>

                <div class="error-message">

                    <?php foreach ($errors as $error): ?>

                        <p><?php echo escape($error); ?></p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <!-- Add Category Form -->
            <section class="content-card">

                <h2>Add New Category</h2>

                <form method="POST" action="categories.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo escape($_SESSION['csrf_token']); ?>"
                    >

                    <div class="form-group">

                        <label for="category_name">Category Name</label>

                        <input
                            type="text"
                            id="category_name"
                            name="category_name"
                            maxlength="100"
                            placeholder="Example: Part-time Job"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="category_type">Category Type</label>

                        <select
                            id="category_type"
                            name="category_type"
                            required
                        >

                            <option value="">Select category type</option>

                            <option value="income">Income</option>

                            <option value="expense">Expense</option>

                        </select>

                    </div>

                    <button type="submit" class="btn btn-primary">
                        Add Category
                    </button>

                </form>

            </section>

            <!-- Income Categories -->
            <section class="content-card">

                <h2>Income Categories</h2>

                <?php if (empty($incomeCategories)): ?>

                    <p>No income categories available.</p>

                <?php else: ?>

                    <div class="category-list">

                        <?php foreach ($incomeCategories as $category): ?>

                            <div class="category-item">

                                <div>

                                    <strong>
                                        <?php echo escape($category['category_name']); ?>
                                    </strong>

                                    <p>Income</p>

                                </div>

                                <div class="category-actions">

                                    <a
                                        href="edit_category.php?id=<?php echo (int)$category['category_id']; ?>"
                                        class="btn-small btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="delete_category.php"
                                        class="inline-form"
                                        onsubmit="return confirm('Are you sure you want to delete this category?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo escape($_SESSION['csrf_token']); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="category_id"
                                            value="<?php echo (int)$category['category_id']; ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn-small btn-delete"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

            <!-- Expense Categories -->
            <section class="content-card">

                <h2>Expense Categories</h2>

                <?php if (empty($expenseCategories)): ?>

                    <p>No expense categories available.</p>

                <?php else: ?>

                    <div class="category-list">

                        <?php foreach ($expenseCategories as $category): ?>

                            <div class="category-item">

                                <div>

                                    <strong>
                                        <?php echo escape($category['category_name']); ?>
                                    </strong>

                                    <p>Expense</p>

                                </div>

                                <div class="category-actions">

                                    <a
                                        href="edit_category.php?id=<?php echo (int)$category['category_id']; ?>"
                                        class="btn-small btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="delete_category.php"
                                        class="inline-form"
                                        onsubmit="return confirm('Are you sure you want to delete this category?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo escape($_SESSION['csrf_token']); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="category_id"
                                            value="<?php echo (int)$category['category_id']; ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn-small btn-delete"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

        </div>

    </main>

</div>

</body>
</html>
