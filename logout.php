<?php
session_start();
session_unset();
session_destroy();
// Redirect to the homepage instead of login
header("Location: index.php"); 
exit;