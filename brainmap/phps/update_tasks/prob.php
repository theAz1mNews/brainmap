<?php
session_start();

ini_set('display_errors', 0);

if (isset($_SESSION["teacher_data"])) {
	$postData = file_get_contents('php://input');
	$data = json_decode($postData, true);

	require_once('../db.php');

	$id = mysqli_real_escape_string($conn, $data['id']);
	$question = mysqli_real_escape_string($conn, $data['question']);
	$answers = $data["answers"] ?? [];
	$extras = $data["extras"] ?? [];

	$check_sql = "SELECT creator FROM uc_cels WHERE id = (SELECT uc_cel_id FROM missing_words_questions WHERE id = $id)";
	$check_res = mysqli_query($conn, $check_sql);

	if ($check_res && mysqli_num_rows($check_res) > 0) {
		$creator = mysqli_fetch_assoc($check_res)["creator"];

		if ($creator == $_SESSION["teacher_data"]["teacher_id"]) {
			$update_data = [
				'question' => $question,
				'word' => $answers
			];

			$type = 0;

			if (!empty($extras)) {
				$update_data['extra-word'] = $extras;
				$type = 1;
			}

			$update_json = mysqli_real_escape_string($conn, json_encode($update_data));

			$sql = "UPDATE missing_words_questions SET type = $type, data = '$update_json' WHERE id = '$id'";

			if (mysqli_query($conn, $sql)) {
				$response = [
					"success" => true,
					"message" => "Деректер сәтті жаңартылды!"
				];
			} else {
				$response = [
					"success" => false,
					"message" => "Деректерді жаңарту кезінде қате орын алды!" //  . mysqli_error($conn)
				];
			}
		} else {
			$response = [
				"success" => false,
				"message" => "Бұл сұрақтың авторы сіз емессіз!"
			];
		}
	} else {
		$response = [
			"success" => false,
			"message" => "Сұрақ табылмады!"
		];
	}
	$conn->close();
} else {
	$response = [
		"success" => false,
		"message" => "Сіз жүйеге кірмегенсіз!"
	];
}

header('Content-Type: application/json');
echo json_encode($response);
?>
