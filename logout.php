<?php
require_once 'config/database.php';
require_once 'config/helpers.php';

if (isset($_SESSION['id_user'])) {
    catat_log($pdo, $_SESSION['id_user'], 'Logout dari sistem');
}

$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;
