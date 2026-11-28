<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

unset($_SESSION['guest_order_ids'], $_SESSION['last_order_id'], $_SESSION['last_order_number']);
unset($_SESSION['user']);
unset($_SESSION['user_id']);
unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);
unset($_SESSION['admin_role']);

header("Location: index.php");
exit;
