
<?php
// config.php - Database configuration
$host = 'localhost';
$username = 'root';
$password = '12345678'; // Default XAMPP password is empty
$database = 'order_management_system';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Helper function to sanitize input
function sanitize_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Helper function to format currency
function format_currency($amount) {
    return '$' . number_format($amount, 2);
}

// Helper function to format date
function format_date($date) {
    return date('Y-m-d H:i:s', strtotime($date));
}
?>