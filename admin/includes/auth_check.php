<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // مسار نسبي حتى يعمل التطبيق في أي مجلد (بدون تثبيت اسم المجلد)
    header('Location: ../../login.php');
    exit;
}
?>