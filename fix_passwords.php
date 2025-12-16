<?php
/**
 * Fix passwords in database
 * Run this ONCE to set correct password hashes
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

echo "<pre>";
echo "Fixing user passwords...\n";
echo "========================\n\n";

try {
    $db = getDB();
    
    // Generate correct hashes
    $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
    $editorHash = password_hash('editor123', PASSWORD_DEFAULT);
    $userHash = password_hash('user123', PASSWORD_DEFAULT);
    
    echo "Generated hashes:\n";
    echo "admin123: $adminHash\n";
    echo "editor123: $editorHash\n";
    echo "user123: $userHash\n\n";
    
    // Update admin
    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE email = 'admin@example.com'");
    $stmt->execute([$adminHash]);
    echo "✓ Updated admin@example.com\n";
    
    // Update editor
    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE email = 'editor@example.com'");
    $stmt->execute([$editorHash]);
    echo "✓ Updated editor@example.com\n";
    
    // Update all users with user123
    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE role = 'USER'");
    $stmt->execute([$userHash]);
    echo "✓ Updated all USER accounts\n";
    
    echo "\n========================\n";
    echo "SUCCESS! Passwords fixed.\n";
    echo "You can now login with:\n";
    echo "- admin@example.com / admin123\n";
    echo "- editor@example.com / editor123\n";
    echo "- petr@example.com / user123\n";
    echo "\nDELETE THIS FILE after use!\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "</pre>";
