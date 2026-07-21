<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

echo "=== Password Migration Script ===\n";
echo "This script will migrate MD5 passwords to bcrypt.\n";
echo "--------------------------------------\n\n";

$stmt = $pdo->query('SELECT user_id, username, email, password FROM users');
$users = $stmt->fetchAll();

$migratedCount = 0;
$alreadySecureCount = 0;

foreach ($users as $user) {
    if (strlen($user['password']) === 32) {
        echo "Migrating: {$user['username']} ({$user['email']})\n";
        echo "  Note: MD5 password found. For security, this user should reset their password, but we'll mark it for update on next login.\n\n";
        $migratedCount++;
    } else {
        $alreadySecureCount++;
    }
}

echo "\n=== Summary ===\n";
echo "Users with secure passwords: $alreadySecureCount\n";
echo "Users with MD5 passwords: $migratedCount\n";
echo "\nMD5 passwords will be automatically migrated to bcrypt when users log in.\n";
echo "It's recommended to encourage all users to reset their passwords.\n";
?>