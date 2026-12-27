
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/auth_check.php';

$userId = (int)$_SESSION['user_id'];

$errors = [];

$id = $_GET['id'] ?? '';

if (!ctype_digit((string)$id) || (int)$id <= 0) {
    http_response_code(400);
    exit('Invalid category ID.');
}

$categoryId = (int)$id;

// Find category belonging to this user.
$findSql = "
    SELECT category_id, category_name, category_type
    FROM categories
    WHERE category_id = :category_id
      AND user_id = :user_id
    LIMIT 1
";

$findStmt = $pdo->prepare($findSql);

$findStmt->execute([
    'category_id' => $categoryId,
    'user_id' => $userId
]);

$category = $findStmt->fetch();

if (!$category) {
    http_response_code(404);
    exit('Category not found.');
}

$categoryName = $category['category_name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $errors[] = 'Invalid form submission. Please try again.';

    } else {

        $categoryName = trim($_POST['category_name'] ?? '');

        if ($categoryName === '') {

            $errors[] = 'Category name is required.';

        } elseif (strlen($categoryName) > 100) {

            $errors[] = 'Category name must not exceed 100 characters.';

        }

        if (empty($errors)) {

            try {

                $updateSql = "
                    UPDATE categories
                    SET category_name = :category_name
                    WHERE category_id = :category_id
                      AND user_id = :user_id
                ";

                $updateStmt = $pdo->prepare($updateSql);

                $updateStmt->execute([
                    'category_name' => $categoryName,
                    'category_id' => $categoryId,
                    'user_id' => $userId
                ]);

                $_SESSION['success_message'] =
                    'Category updated successfully!';

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: categories.php');
                exit;

            } catch (PDOException $e) {

                if ($e->getCode() === '23000') {

                    $errors[] =
                        'A category with this name and type already exists.';

                } else {

                    error_log('Category update error: ' . $e->getMessage());

                    $errors[] =
                        'Unable to update category. Please try again.';
                }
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

    <title>Edit Category | Personal Finance</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<nav class="navbar">

    <div class="container nav-content">

        <a href="dashboard.php" class="logo">
            Personal<span>Finance</span>
        </a>

        <a href="categories.php" class="nav-link">
            Back to Categories
        </a>

    </div>

</nav>

<main class="container page-content">

    <section class="content-card">

        <h1>Edit Category</h1>

        <p>
            Category Type:
            <strong><?php echo escape(ucfirst($category['category_type'])); ?></strong>
        </p>

        <?php if (!empty($errors)): ?>

            <div class="error-message">

                <?php foreach ($errors as $error): ?>

                    <p><?php echo escape($error); ?></p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <form method="POST" action="edit_category.php?id=<?php
            echo $categoryId;
        ?>">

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
                    value="<?php echo escape($categoryName); ?>"
                    required
                >

            </div>

            <button type="submit" class="btn btn-primary">
                Update Category
            </button>

            <a href="categories.php" class="btn-small btn-edit">
                Cancel
            </a>

        </form>

    </section>

</main>

</body>
</html>
