<?php

$password = "Admin@123456";

$hash = '$2y$10$pSUyghBpwlh95ewyR.ohru2otZomoI1Mhe.fNjOwEkD.RtQVfdZVe';

echo "<pre>";
var_dump(password_verify($password, $hash));