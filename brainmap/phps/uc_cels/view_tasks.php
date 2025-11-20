<?php
session_start();

ini_set('display_errors', 0);

if (isset($_SESSION["teacher_data"])) {
	$postData = file_get_contents('php://input');
	$data = json_decode($postData, true);

	//require_once('../db.php');

	if (intval($data['id'])) {
		$id = $data['id'];
		require_once("../db.php");

		$sql = "SELECT creator FROM uc_cels WHERE id = $id";
		$res = $conn -> query($sql);

		if ($res -> num_rows > 0) {
			$creator = $res -> fetch_assoc()['creator'];

			if ($creator == $_SESSION['teacher_data']['teacher_id'] || true) {
				$_SESSION["teacher_data"]["view_tasks"] = $id;
				
				$response = [
					"success" => true,
					"message" => "Ақпараттар табылды!"
				];
			} else {
				$response = [
					"success" => false,
					"message" => "Бұл сіздің оқу мақсатыңыз емес! "
				];
			}
		} else {
			$response = [
				"success" => false,
				"message" => "Оқу мақсаты табылмады!"
			];
		}

		$conn -> close();
	} else {
		$response = [
			"success" => false,
			"message" => "Ақпарат қате енгізілді!"
		];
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