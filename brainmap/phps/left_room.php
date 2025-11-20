<?php

session_start();

unset($_SESSION["student_data"]["res_list"]);
unset($_SESSION["student_data"]["room"]);
unset($_SESSION["student_data"]["already_time"]);
unset($_SESSION["student_data"]["room1"]);
unset($_SESSION["student_data"]["questions"]);
unset($_SESSION["student_data"]["answers"]);
unset($_SESSION["student_data"]["finish_time"]);
unset($_SESSION["student_data"]["room_uc_cels"]);
unset($_SESSION["student_data"]["room_start"]);

require_once("./db.php");
$ssql = "UPDATE students SET room = 0, timee = '' WHERE id = ".$_SESSION["student_data"]["student_id"];
if (mysqli_query($conn, $ssql))
$conn->close();

header("Location: /");

?>