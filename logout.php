<?php
session_start();
session_destroy();
header("Location: /CN/login.php?logout=1");
exit();
?>
