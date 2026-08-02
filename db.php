<?php
// ==========================================
// NexBus: Database Connection Configuration
// ==========================================

// Define Database Constants
define('DB_HOST', 'localhost');
// MAMP default username is usually 'root'
define('DB_USER', 'root');
// MAMP default password is usually 'root'. If you get an error, try an empty string ''.
define('DB_PASS', 'root');
define('DB_NAME', 'nexbus');

// We use PDO (PHP Data Objects) instead of MySQLi because it is more secure, 
// supports multiple database types, and makes writing prepared statements easier.
try {
    // Set DSN (Data Source Name)
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    
    // Create a PDO instance
    $pdo = new PDO($dsn, DB_USER, DB_PASS);
    
    // Set PDO error mode to exception to catch errors easily
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Set default fetch mode to Associative Array (makes it easier to loop through results)
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    // If connection fails, stop the script and display the error cleanly
    die("<div style='background-color: #ffcccc; color: #cc0000; padding: 20px; font-family: sans-serif; border-radius: 5px; margin: 20px;'>
            <strong>Database Connection Failed!</strong><br>
            Please ensure that MAMP MySQL is running, and the 'nexbus' database has been imported.<br>
            <em>Error: " . $e->getMessage() . "</em>
         </div>");
}
?>
