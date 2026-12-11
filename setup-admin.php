<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}
$existing = (int) database()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
if ($existing > 0) {
    fwrite(STDERR, "An admin account already exists. Use the admin sign-in page.\n");
    exit(1);
}
$email = strtolower(trim((string) ($argv[1] ?? '')));
$name = trim((string) ($argv[2] ?? 'Store Admin'));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php admin/setup-admin.php admin@example.com \"Admin Name\" (password is read securely from stdin)\n");
    exit(1);
}
fwrite(STDOUT, "Choose an admin password (at least 12 characters): ");
$password = trim((string) fgets(STDIN));
if (strlen($password) < 12) {
    fwrite(STDERR, "\nPassword must be at least 12 characters.\n");
    exit(1);
}
$statement = database()->prepare('INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?)');
$statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
fwrite(STDOUT, "Admin account created for {$email}.\n");
