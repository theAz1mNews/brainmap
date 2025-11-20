<?php
session_start();

ini_set('display_errors', 0);

$response = [];

if (isset($_SESSION["teacher_data"])) {
	if ($_SERVER["REQUEST_METHOD"] == "GET") {
		$postData = file_get_contents('php://input');
		$data = json_decode($postData, true);

		if (!isset($_SESSION["teacher_data"]["analyze_room"])) {
			$response = [
				"success" => false,
				//"data" => $passeds,
				"message" => "Бөлме таңдаңыз!"
			];
		} elseif (!isset($_SESSION["teacher_data"]["room_lit"])) {
			$response = [
				"success" => false,
				//"data" => $passeds,
				"message" => "Сынып таңдаңыз!"
			];
		} else {

			$_SESSION["teacher_data"]["analyze_data"]["room"] = $_SESSION["teacher_data"]["analyze_room"];
			$_SESSION["teacher_data"]["analyze_data"]["lit"] = $_SESSION["teacher_data"]["room_lit"];

			unset($_SESSION["teacher_data"]["room_lit"]);

			$response = [
				"success" => true,
				"message" => "Ақпараттар табылды!"
			];
		}
    }
} else {
	$response = [
		"success" => false,
		"message" => "Сіз жүйеде емессіз!"
	];
}

header('Content-Type: application/json');
echo json_encode($response);

?>