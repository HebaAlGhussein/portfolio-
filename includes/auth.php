<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function currentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function login($id) {
    // تجديد session id لمنع هجمات session fixation
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
}

function logout() {
    // يمسح القيم
    session_unset();
    // يدمر السيشن
    session_destroy();
}