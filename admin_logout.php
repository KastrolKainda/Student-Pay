<?php
session_start();
session_destroy();

// Redirect to admin login with success message
header('Location: admin_login.php?logout=success');
exit();
?>
