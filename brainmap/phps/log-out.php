<?php

session_start();
session_destroy();
$_SESSION["welcome_intro"] = true;
foreach ($_COOKIE as $key => $value) {
    setcookie($key, "", time() - 3600, "/");
    unset($_COOKIE[$key]);
}
echo "All cookies deleted.";
header("Location: /");

?>