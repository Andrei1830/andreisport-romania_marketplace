<?php
require "config/mail.php";

echo sendResetEmail("EMAIL_TAU@gmail.com", "https://google.com")
    ? "MAIL OK"
    : "MAIL FAILED";
