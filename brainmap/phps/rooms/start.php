<?php
header("Content-Type: application/json; charset=utf-8");

session_start();

ini_set('display_errors', 0);

$response = [];

if (isset($_SESSION["student_data"])) {
    $postData = file_get_contents('php://input');
    $data = json_decode($postData, true);

    if (!empty($data["id"]) && !empty($data["password"])) {
        require_once('../db.php');

        $roomId = mysqli_real_escape_string($conn, $data["id"]);
        $password = mysqli_real_escape_string($conn, $data["password"]);
		$studentClass = preg_replace('/\D/', '', $_SESSION["student_data"]["clas"]);
		

        // Use prepared statements to prevent SQL injection
        $sql = "SELECT id, room_password FROM exam_rooms WHERE id = ? AND class = ?";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("ii", $roomId, $studentClass); // 'i' for integer
            $stmt->execute();
            $result = $stmt->get_result();
			

            if ($result->num_rows > 0) {
                $room = $result->fetch_assoc();

                if ($password == $room['room_password'] || $_SESSION["student_data"]["user_status"] > 1) {
					$_SESSION["student_data"]["room"] = $room["id"];
						date_default_timezone_set('Asia/Almaty');
					$ssql = "UPDATE students SET room = $roomId, timee = '".date("H:i:s")."' WHERE id = ".$_SESSION["student_data"]["student_id"];
					if ($conn->query($ssql)) {}
					
					
                    $response = [
                        "success" => true,
                        "message" => "Сәттілік!",
                    ];
                } else {
                    $response = [
                        "success" => false,
                        "message" => "Қате құпия сөз енгізілді!"
                    ];
                }
            } else {
                $response = [
                    "success" => false,
                    "message" => "Бөлме кодын қате енгіздіңіз! {$roomId} {$password} {$studentClass}"
                ];
            }

            $stmt->close();
			$conn -> close();
			
        } else {
            $response = [
                "success" => false,
                "message" => "Қате ақпарат кірітілді!"
            ];
        }
    } else {
        $response = [
            "success" => false,
            "message" => "Қате ақпарат кірітілді!"
        ];
    }
} else {
    $response = [
        "success" => false,
        "message" => "Сіз жүйеде емессіз!"
    ];
}

echo json_encode($response);
?>