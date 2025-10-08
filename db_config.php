<?php
if(session_status()===PHP_SESSION_NONE){
    session_start();
  }

  date_default_timezone_set('Africa/Accra'); // Set your desired timezone

  $host = "localhost";
  $dbname = "qr_attendance";
  $username = "root";
  $password = "";

  error_reporting(E_ALL);
  ini_set('displaying_errors', 1);


  try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    // echo "MYsql connection successful!";
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    $pdo->exec("SET NAMES utf8");

  } catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
  }

  // Function to sanitize input data
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Check if user is admin
function is_admin_logged_in() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// Redirect if not admin
function redirect_if_not_admin() {
    if (!is_admin_logged_in()) {
        header("Location: admin_login.php");
        exit();
    }
}

?>