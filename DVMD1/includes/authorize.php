<?php
// Simple authorization helpers for DVMD
session_start();
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/roles.php';

function require_login()
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function require_role($allowed)
{
    require_login();
    if (is_array($allowed)) {
        if (!has_role($allowed)) {
            header('HTTP/1.1 403 Forbidden');
            echo 'Forbidden';
            exit;
        }
    } else {
        if (!has_role($allowed)) {
            header('HTTP/1.1 403 Forbidden');
            echo 'Forbidden';
            exit;
        }
    }
}

function require_admin()
{
    require_login();
    if (!is_admin()) {
        header('HTTP/1.1 403 Forbidden');
        echo 'Forbidden';
        exit;
    }
}

?>
