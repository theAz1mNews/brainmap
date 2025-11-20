<?php
session_start();

require_once("../phps/db.php");

$stmt = "SELECT room_uc_cels FROM exam_rooms WHERE id = {$_GET["id"]}";

$res = $conn -> query($stmt);

if ($res) {
	echo $res;
}



?>