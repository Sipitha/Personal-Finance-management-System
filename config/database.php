
<?php

// 1. Database configuration

$host = "localhost";
$dbname = "pfms_db";
$username = "root";
$password = "";
$charset = "utf8mb4";


// 2. Create the database connection string

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";


// 3. PDO connection options

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
];


// 4. Connect PHP with MySQL

try {

    $pdo = new PDO($dsn, $username, $password, $options);

} catch (PDOException $e) {

    die("Database connection failed: " . $e->getMessage());

}

?>
