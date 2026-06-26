<?php
require_once 'includes/functions.php';

$password = '123456';
$hash = '$2y$10$iZYs2vwY0nBIUBQHPGQdz.0vuBwVu.G4GAkwGeOwpf6a3eHNZNK5.';

if (verifyPassword($password, $hash)) {
    echo "Password is correct.\n";
} else {
    echo "Password is incorrect.\n";
}
?>

