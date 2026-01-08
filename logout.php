<?php
session_start();
require_once 'auth.php';


logout();

header('Location: index.php?message=logout_success');
exit;
?>

