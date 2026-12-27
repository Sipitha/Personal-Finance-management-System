
<?php

require_once __DIR__ . '/../config/session.php';

// Check whether a user is logged in.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
