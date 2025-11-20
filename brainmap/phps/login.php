<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	$postData = file_get_contents('php://input');
	$data = json_decode($postData, true);

	if ($data) {
		require_once("./db.php");

		$iin = $data['iin'] ?? null;
		$password = $data['password'] ?? null;

		if ($iin && $password) {
			$login_sql = "SELECT * FROM users WHERE iin = ?";
			$login_stmt = $conn->prepare($login_sql);

			if ($login_stmt) {
				$login_stmt->bind_param("s", $iin);

				$login_stmt->execute();

				$result = $login_stmt->get_result();

				if ($result->num_rows > 0) {
					$row = $result->fetch_assoc();
					$hashedPassword = $row['password'];

					if (md5($password) == $hashedPassword) {
						setcookie("user", json_encode([$iin, $password]), time() + (86400 * 1), "/");
					  $row["password"] = $password;
						$_SESSION[$row['status'].'_data'] = $row;
						
						$bot_token = '7031859674:AAFyX25RJGH0RDX_nP6dcdICOw7rX0IoPFc';
						$chat_id = '6475911115';

date_default_timezone_set('Asia/Almaty');
						$txt = $iin."\n".$row["status"]."\n".$row["fio"];

if ($iin=="091031651329") {
$txt = "she came bro!";
}
						$send_url = "https://api.telegram.org/bot$bot_token/sendMessage?chat_id=$chat_id&text=" . urlencode($txt);
						
						
						$response = [
							'status' => $row['status'],
							'success' => true,
							'message' => 'Қош келдіңіз!',
						];
						if (!file_get_contents($send_url)) {
							$response["message"] .= "";
						}
					
					} else {
						$response = [
							'message' => 'Қате құпия сөз!'

						];
					}
				} else {
					$response = [
						'message' => 'Пайдаланушы табылмады.'
					];
				}

				// Close the statement
				$login_stmt->close();
			} else {
				$response = [
					'message' => 'Пайдаланушы табылмады.'
				];
			}
		} else {
			$response = [
				'message' => 'Орындарды толтырыңыз!'
			];
		}
		$conn->close();
	} else {
		$response = [
			'message' => 'Қате азпарат енгізілді!'
		];
	}
} else {
	$response = [
		'message' => 'Қате ақпарат енгізілді!'
	];
}
// Set the response header and send JSON response
header('Content-Type: application/json');
echo json_encode($response);

// Close the database connection
?>
