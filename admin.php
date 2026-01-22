<?php

$password = '1234567890';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Hash untuk password: " . $hash;
?>