<?php
session_start();
// Destroy all session data
session_destroy();

// Redirect to logged out page
header("Location: logged_out.php");
exit();
?>