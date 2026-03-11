<?php
// Session management and role checking



// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

// Get current user role
function getUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

// Get current user info
function getUserInfo() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'name' => $_SESSION['user_name'] ?? null,
        'role' => $_SESSION['role'] ?? null
    ];
}

// Check if user has specific role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Require login - redirect to login if not authenticated
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.html');
        exit;
    }
}

// Require specific role
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        // Redirect to appropriate dashboard based on role
        if (hasRole('physician')) {
            header('Location: physician_dashboard.php');
        } elseif (hasRole('nurse')) {
            header('Location: nurse_dashboard.php');
        } else {
            header('Location: login.html');
        }
        exit;
    }
}

// Redirect to role-specific dashboard
function redirectToDashboard() {
    if (!isLoggedIn()) {
        header('Location: login.html');
        exit;
    }
    
    if (hasRole('physician')) {
        header('Location: physician_dashboard.php');
    } elseif (hasRole('nurse')) {
        header('Location: nurse_dashboard.php');
    } else {
        header('Location: index.html');
    }
    exit;
}

