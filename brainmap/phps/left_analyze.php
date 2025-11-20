<?php

session_start();

unset($_SESSION["teacher_data"]["analyze_data"]);
unset($_SESSION['teacher_data']['teacher_file']);
unset($_SESSION['teacher_data']['h_analyze_uc_cels']);
unset($_SESSION['teacher_data']['h_analyze_cels']);
unset($_SESSION['teacher_data']['h_analyze_class']);
unset($_SESSION['teacher_data']['director_data']);

header("Location: /");

?>