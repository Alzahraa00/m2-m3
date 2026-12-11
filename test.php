<?php

$hash = password_hash("12345", PASSWORD_DEFAULT);

echo $hash;

echo "<br>";

if (password_verify("12345", $hash)) {
    echo "Password is correct!";
} else {
    echo "Password is incorrect!";
}

?>