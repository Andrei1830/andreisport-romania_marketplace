<?php
require "../config.php";

// Destroy only the user session key, keep admin session intact if present
unset($_SESSION['user']);

// If no other sessions remain, destroy completely
if (empty($_SESSION)) {
    session_destroy();
}

header("Location: ../index.php");
exit;