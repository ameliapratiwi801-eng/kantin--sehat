<?php
unset($_SEESION['username']);
session_destroy();
header("Location: login.php");
?>