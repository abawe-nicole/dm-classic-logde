<?php
session_start();
unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_csrf']);
session_regenerate_id(true);
header('Location: staff-login.html');
exit;
