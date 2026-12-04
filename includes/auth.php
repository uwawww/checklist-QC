<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Auth telah dinonaktifkan. Aplikasi checklist sekarang dapat diakses tanpa login.
 */
function isLoggedIn() {
    return false;
}

function currentUser() {
    return null;
}

function isAdmin() {
    return false;
}

function isUser() {
    return false;
}

function requireLogin() {
    return;
}

function requireAdmin() {
    return;
}
