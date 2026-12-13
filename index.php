<?php
session_start();

if (!empty($_SESSION['user']) || !empty($_SESSION['id_user'])) {
    header('Location: frontend/dashboard.php');
    exit;
}

header('Location: frontend/login.php');
exit;
