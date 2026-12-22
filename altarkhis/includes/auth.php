<?php
/**
 * Auth Include - Altarkhis
 * Session check for Orang Tua, Musyrif, Kesiswaan, Security
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_role($required_role) {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header('Location: ../auth/login.php');
        exit;
    }

    if ($_SESSION['role'] !== $required_role && $_SESSION['role'] !== 'admin') {
        header('Location: ../auth/login.php?error=unauthorized');
        exit;
    }
}
