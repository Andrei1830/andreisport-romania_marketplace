<?php
require "../config.php"; // session_start() este în config.php
 
if (isset($_SESSION['admin'])) {
    // Admin already logged in — go straight to dashboard
    header("Location: dashboard.php");
} else {
    // Not logged in — go to login page
    header("Location: login.php");
}
exit;
 