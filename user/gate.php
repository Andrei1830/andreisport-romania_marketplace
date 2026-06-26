<?php
require "../config.php";

if (isset($_SESSION['user'])) {
    header("Location: profile.php");
} else {
    header("Location: login.php");
}
exit;