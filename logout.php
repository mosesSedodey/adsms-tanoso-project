<?php
// logout.php — Destroy session cleanly
session_start();
session_unset();
session_destroy();
header('Location: /almighty_driving_school/index.php');
exit;
