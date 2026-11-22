<?php
$adminTitle = isset($title) && is_string($title)
    ? $title
    : 'Quản trị Flora';

$adminName = (string) (
    $_SESSION['full_name']
    ?? $_SESSION['user']['full_name']
    ?? ''
);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($adminTitle) ?></title>

    <link rel="stylesheet" href="assets/css/common.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/common.css') ?>">
    <link rel="stylesheet" href="assets/css/admin.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/admin.css') ?>">
    <link rel="stylesheet" href="assets/css/admin-system.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/admin-system.css') ?>">
    <link rel="stylesheet" href="assets/css/motion.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/motion.css') ?>">
    <script src="assets/js/image-fallback.js"></script>
</head>

<body class="flora-admin">
    <button class="admin-mobile-menu" type="button" aria-label="Mở menu" aria-expanded="false">
        <svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <div class="admin-shell">