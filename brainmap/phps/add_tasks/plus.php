<?php
session_start();

ini_set('display_errors', 0);

if (isset($_SESSION["teacher_data"])) {
	$postData = file_get_contents('php://input');
	$data = json_decode($postData, true);

	require_once('../db.php');

	$uc_cel_id = mysqli_real_escape_string($conn, $data['uc_cel_id']);

	$check_sql = "SELECT creator FROM uc_cels WHERE id = '$uc_cel_id'";
	$check_res = mysqli_query($conn, $check_sql);

	if ($check_res && $check_res->num_rows > 0) {
		$creator = $check_res->fetch_assoc()["creator"];

		if ($creator == $_SESSION["teacher_data"]["teacher_id"] || true) {
			$inputs = $data['inputs'];
			$text = mysqli_real_escape_string($conn, $inputs[0]);
			$question1 = mysqli_real_escape_string($conn, $inputs[1]);
			$answer1   = mysqli_real_escape_string($conn, $inputs[2]);
			$question2 = mysqli_real_escape_string($conn, $inputs[3]);
			$answer2   = mysqli_real_escape_string($conn, $inputs[4]);
			$question3 = mysqli_real_escape_string($conn, $inputs[5]);
			$answer3   = mysqli_real_escape_string($conn, $inputs[6]);
			$question4 = mysqli_real_escape_string($conn, $inputs[7]);
			$answer4   = mysqli_real_escape_string($conn, $inputs[8]);

			$sql = "INSERT INTO plus (uc_cel_id, text, question1, question2, question3, question4, answer1, answer2, answer3, answer4) 
                    VALUES ('$uc_cel_id', '$text', '$question1', '$question2', '$question3', '$question4', '$answer1', '$answer2', '$answer3', '$answer4')";

			if (mysqli_query($conn, $sql)) {
				$append_ball_sql = "UPDATE uc_cels SET max_bal = max_bal+4 WHERE id = ".$uc_cel_id;

				if (mysqli_query($conn, $append_ball_sql)) {
					$response = [
						"success" => true,
						"message" => "Тапсырма енгізілді!"
					];
				} else {
					$response = [
						"success" => true,
						"message" => "Тапсырма енгізілді!"
					];
				}
			} else {
				$response = [
					"success" => false,
					"message" => "Тапсырма енгізуде қате кетті!"// . mysqli_error($conn)
				];
			}
		} else {
			$response = [
				"success" => false,
				"message" => "Бұл сіздің оқу мақсатыңыз емес!"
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
		"message" => "Сіз жүйеде емессіз!"
	];
}

header('Content-Type: application/json');
echo json_encode($response);
?>