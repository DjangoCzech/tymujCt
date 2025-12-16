<?php
/**
 * Generate correct password hashes for seed data
 * Run this script to get proper password hashes
 */

$passwords = [
    'admin123' => null,
    'editor123' => null,
    'user123' => null
];

echo "Password hashes for seed.sql:\n";
echo "================================\n\n";

foreach ($passwords as $password => $hash) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "Password: $password\n";
    echo "Hash: $hash\n\n";
}

echo "\nCopy these hashes to your seed.sql file!\n";
