<?php

$servername = "localhost:3306";
$username = "brainmap";
$password = "braINMAP";
$dbname = "brain-tables";

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die(mysqli_connect_error());
} else {
    "succesfully :)";
};

?>