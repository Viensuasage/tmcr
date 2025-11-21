<?php
// Simple Session Management for TMCR System
// This replaces the complex role_access.php and session_utils.php

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Simple session validation
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Check if user is superadmin
 */
function isSuperAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'superadmin';
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Get current user role
 */
function getUserRole() {
    return $_SESSION['role'] ?? 'admin';
}

/**
 * Get current user ID
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current username
 */
function getUsername() {
    return $_SESSION['name'] ?? '';
}

/**
 * Require login - redirect to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: index.php");
        exit;
    }
}

/**
 * Require superadmin access
 */
function requireSuperAdmin() {
    requireLogin();
    if (!isSuperAdmin()) {
        header("Location: dashboard.php?error=access_denied");
        exit;
    }
}

/**
 * Simple session initialization
 */
function initializeSession($userId, $username, $role, $fullName = '') {
    try {
        $_SESSION['user_id'] = $userId;
        $_SESSION['name'] = $username;
        $_SESSION['role'] = $role;
        $_SESSION['full_name'] = $fullName;
        $_SESSION['login_time'] = time();
        return true;
    } catch (Exception $e) {
        error_log("Session initialization failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Destroy session
 */
function destroySession() {
    session_unset();
    session_destroy();
}

/**
 * Get session info
 */
function getSessionInfo() {
    return [
        'user_id' => getUserId(),
        'name' => getUsername(),
        'role' => getUserRole(),
        'is_superadmin' => isSuperAdmin(),
        'is_admin' => isAdmin(),
        'login_time' => $_SESSION['login_time'] ?? null
    ];
}

/**
 * Auto-validate session for protected pages
 */
function autoValidateSession() {
    $currentPage = basename($_SERVER['PHP_SELF']);
    $publicPages = ['login.php', 'index.php', 'property_selection.php'];
    
    if (!in_array($currentPage, $publicPages)) {
        requireLogin();
    }
}
?>
