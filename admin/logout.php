<?php
require "../config.php";
 
// Destroy session completely
session_unset();
session_destroy();
 
// Redirect to main page
header("Location: ../index.php");
exit;