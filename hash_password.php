<?php
require_once 'includes/functions.php';

$password = '123456';
$hashed_password = hashPassword($password);
echo $hashed_password;
?>

