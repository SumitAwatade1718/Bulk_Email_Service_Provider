<?php
$host = "localhost"; // Change if your database is hosted elsewhere
$username = "root"; // Change according to your database user
$password = ""; // Set your database password
$database = "email"; // Your database name

// Create a connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>