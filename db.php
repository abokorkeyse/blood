<?php
require_once 'config.php';

// Create database connection with error handling
function getConnection() {
    static $conn = null;
    
    if ($conn === null) {
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($conn->connect_error) {
                throw new Exception("Database connection failed: " . $conn->connect_error);
            }
            
            // Set charset to UTF-8
            $conn->set_charset("utf8mb4");
            
        } catch (Exception $e) {
            if (DEBUG_MODE) {
                die("Database Error: " . $e->getMessage());
            } else {
                die("Database connection error. Please try again later.");
            }
        }
    }
    
    return $conn;
}

// Get connection
$conn = getConnection();

// Helper function to safely close connection (only call manually if needed)
function closeConnection() {
    global $conn;
    
    if ($conn && $conn instanceof mysqli) {
        try {
            if (!$conn->connect_error) {
                $conn->close();
            }
        } catch (Exception $e) {
            // Connection already closed, ignore error
        }
    }
}

// Note: We're not registering shutdown function to avoid conflicts
// The connection will be automatically closed when the script ends
?>
