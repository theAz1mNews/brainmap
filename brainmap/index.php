<?php
session_start();

if (isset($_SESSION['director_data'])) {
	require_once('./pages/director.php');

} elseif (isset($_SESSION['teacher_data'])) {
	if (isset($_SESSION["teacher_data"]["view_tasks"])) {
		require_once("./pages/view_tasks.php");
	} elseif (isset($_SESSION["teacher_data"]["h_analyze_uc_cels"])) {
		require_once('./pages/hand_analyze_1.php');
	} elseif (isset($_SESSION["teacher_data"]["analyze_data"])) {
		require_once('./pages/analyze.php');
	} else {
		require_once('./pages/teacher.php');
	}

} elseif (isset($_SESSION['student_data'])) {
	if (isset($_SESSION["student_data"]["res_list"])) {
		$res = "";
		require_once("./pages/room2.php");
	} elseif (isset($_SESSION['student_data']["room"])) {
		require_once('./pages/room1.php');
	} else {
		require_once('./pages/student.php');
	}

} elseif (isset($_SESSION['admin_data'])) {
	require_once('./pages/admin.php');

} else {
	require_once('./pages/login.php');
}

?>
