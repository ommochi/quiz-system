<?php
require_once __DIR__ . '/functions.php';

// REMOVED: emailExists() function - now using the one from functions.php

// Register new user
function registerUser($data) {
    global $conn;
    
    $name = sanitize($data['name']);
    $email = sanitize($data['email']);
    $password = password_hash($data['password'], PASSWORD_DEFAULT);
    $city = sanitize($data['city'] ?? '');
    $gender = sanitize($data['gender'] ?? 'Other');
    $mobile = sanitize($data['mobile'] ?? '');
    
    $sql = "INSERT INTO users (name, email, password, city, gender, mobile) 
            VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssss", $name, $email, $password, $city, $gender, $mobile);
    
    if ($stmt->execute()) {
        return ['success' => true, 'user_id' => $stmt->insert_id];
    }
    return ['success' => false, 'message' => 'Registration failed'];
}

// Login function
function login($email, $password) {
    global $conn;
    
    $email = sanitize($email);
    
    // Check admin
    $sql = "SELECT * FROM admin WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_email'] = $admin['email'];
        return ['success' => true, 'is_admin' => true, 'redirect' => '../admin/dashboard.php'];
    }
    
    // Check user
    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        
        // Update last login
        $conn->query("UPDATE users SET last_login = NOW() WHERE id = {$user['id']}");
        
        return ['success' => true, 'is_admin' => false, 'redirect' => '../user/dashboard.php'];
    }
    
    return ['success' => false, 'message' => 'Invalid email or password'];
}

// Logout
function logout() {
    session_destroy();
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    session_regenerate_id(true);
    return true;
}

// Require authentication
function requireAuth($admin_only = false) {
    if (!isLoggedIn()) {
        redirect('../user/login.php');
    }
    if ($admin_only && !isAdmin()) {
        redirect('../user/dashboard.php');
    }
}

// Require no authentication
function requireNoAuth() {
    if (isLoggedIn()) {
        if (isAdmin()) {
            redirect('../admin/dashboard.php');
        } else {
            redirect('../user/dashboard.php');
        }
    }
}
?>