<?php
$password = 'D33pw3b2022';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo $hash;
?>
