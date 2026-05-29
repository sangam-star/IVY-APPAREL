<?php
/**
 * CLI script to create the first Super Admin.
 *
 * Usage (from project root):
 *   C:\xampp\php\php.exe setup\create_super_admin.php
 *
 * Security: DELETE or DISABLE this file after creating the first Super Admin.
 * This file must NEVER be accessible from the web.
 */

if (PHP_SAPI !== 'cli') {
    die("This script can only be run from the command line.\n");
}

require_once __DIR__ . '/../app/config/database.php';

// Check if a Super Admin already exists
$count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin' AND deleted_at IS NULL")->fetchColumn();
if ($count > 0) {
    echo "ERROR: A Super Admin already exists ($count found).\n";
    echo "Only one Super Admin is allowed.\n";
    exit(1);
}

echo "=== Create Super Admin ===\n\n";

// Read input
echo "Full Name: ";
$name = trim(fgets(STDIN));

echo "Email: ";
$email = trim(fgets(STDIN));

echo "Password (min 8 chars): ";
system('stty -echo');
$password = trim(fgets(STDIN));
system('stty echo');
echo "\n";

echo "Confirm Password: ";
system('stty -echo');
$confirm = trim(fgets(STDIN));
system('stty echo');
echo "\n";

// Validate
$errors = [];
if (strlen($name) < 2) $errors[] = "Name must be at least 2 characters.";
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters.";
if ($password !== $confirm) $errors[] = "Passwords do not match.";

// Check email uniqueness
$check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND deleted_at IS NULL");
$check->execute([$email]);
if ($check->fetch()) $errors[] = "A user with this email already exists.";

if (!empty($errors)) {
    echo "\nERRORS:\n";
    foreach ($errors as $e) echo "  - $e\n";
    exit(1);
}

// Create Super Admin
$hash = password_hash($password, PASSWORD_BCRYPT);
$stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, is_active, email_verified, role_id) VALUES (?, ?, ?, 'super_admin', 1, 1, 1)");
$stmt->execute([$name, $email, $hash]);
$id = $pdo->lastInsertId();

echo "\n=== Super Admin created successfully! ===\n";
echo "  ID: $id\n";
echo "  Name: $name\n";
echo "  Email: $email\n";
echo "  Role: super_admin\n";
echo "  Login at: " . ADMIN_URL . "login.php\n";
echo "\nIMPORTANT: DELETE or DISABLE this setup file now!\n";
