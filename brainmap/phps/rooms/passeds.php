<?php
session_start();

ini_set('display_errors', 0);

if (isset($_SESSION["teacher_data"])) {
	if ($_SERVER["REQUEST_METHOD"] == "POST") {
		$postData = file_get_contents('php://input');
		$data = json_decode($postData, true);

		require_once('../db.php');

		$room_id = mysqli_real_escape_string($conn, $data['id']);
		$_SESSION["teacher_data"]["analyze_room"] = $room_id;

		$sql = "SELECT passed_room.lit, passed_room.timee, passed_room.s_b, students.id, students.fio FROM passed_room JOIN students ON passed_room.s_id = students.id WHERE passed_room.r_id = $room_id";
		$res = mysqli_query($conn, $sql);

		if ($res && $res->num_rows > 0) {
			$passeds = [];
			while ($row = $res -> fetch_assoc()) {
				$passeds[] = [
					"lit" => $row["lit"],
					"fio" => $row["fio"],
					"date" => $row["timee"],
					"ball" => $row["s_b"],
				];
			}
			$response = [
				"success" => true,
				"data" => $passeds,
				"message" => "Ақпараттар табылды!"
			];
		} else {
			$response = [
				"success" => false,
				"message" => "Ақпараттар табылмады! "//.$sql
			];
		}
		$conn -> close();
	} elseif ($_SERVER["REQUEST_METHOD"] == "SORT") {
		$sort_post = file_get_contents('php://input');
		$sort_data = json_decode($sort_post, true);

		require_once('../db.php');

		$room_id = $_SESSION["teacher_data"]["analyze_room"];
		$room_lit = mysqli_real_escape_string($conn, $sort_data['lit']);
		$_SESSION["teacher_data"]["room_lit"] = $room_lit;

		$sql = "SELECT passed_room.lit, passed_room.timee, passed_room.s_b, students.id, students.fio FROM passed_room JOIN students ON passed_room.s_id = students.id WHERE passed_room.r_id = $room_id AND passed_room.lit = '".$room_lit."'";
		$res = mysqli_query($conn, $sql);

		if ($res && $res->num_rows > 0) {
			$passeds = [];
			while ($row = $res -> fetch_assoc()) {
				$passeds[] = [
					"lit" => $row["lit"],
					"fio" => $row["fio"],
					"date" => $row["timee"],
					"ball" => $row["s_b"],
				];
			}
			$response = [
				"success" => true,
				"data" => $passeds,
				"message" => "Ақпараттар табылды!"
			];
		} else {
			$response = [
				"success" => false,
				"message" => "Ақпараттар табылмады! "//.$sql
			];
		}
		$conn -> close();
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