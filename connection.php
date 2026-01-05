<?php
// Load environment variables from .env file
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    die('Please install vlucas/phpdotenv via Composer');
}

if (!file_exists(__DIR__ . '/.env')) {
    die('Error: .env file is missing. Please create one with the required configuration.');
}

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
try {
    $dotenv->load();
} catch (Exception $e) {
    die('Error loading .env file: ' . $e->getMessage());
}

$db = new mysqli($_ENV['DB_HOST'], $_ENV['DB_USER'], $_ENV['DB_PASSWORD'], $_ENV['DB_NAME']);

// Debug output to verify environment variables

// No echo statement (clean connection)

?>
