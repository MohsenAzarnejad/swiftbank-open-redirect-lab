<?php
/* SwiftBank - logout */
session_start();
$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;
