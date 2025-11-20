<?php
session_start();

// Disable error reporting for production
ini_set('display_errors', 0);

$response = [];

// Check if teacher session exists
if (isset($_SESSION["teacher_data"])) {
    // Get raw input data
    $postData = file_get_contents('php://input');
    $data = json_decode($postData, true);
    
    if ($data) {
        // Include database connection
        require_once('../db.php');

        // Get teacher ID from session
        $teacher_id = $_SESSION["teacher_data"]["teacher_id"];

        // Sanitize and validate input data
        $room_clas = mysqli_real_escape_string($conn, $data["clas"] ?? '');
        $room_type = mysqli_real_escape_string($conn, $data["type"] ?? '');
        $room_time = mysqli_real_escape_string($conn, $data["time"] ?? '');
		$room_from = mysqli_real_escape_string($conn, $data["from"] ?? '');
		$room_till = mysqli_real_escape_string($conn, $data["till"] ?? '');
        $room_title = mysqli_real_escape_string($conn, $data["title"] ?? '');
        $room_password = mysqli_real_escape_string($conn, $data["password"] ?? '');
        $room_uc_cels = $data["uc_cels"] ?? [];
		
		$room_type = "БЖБ";
		
		if ($room_time > 25) {
			$room_type = "ТЖБ";
		}
		
		$room_month = intval(explode("-", $room_from)[1]);

$chorak = 0;
if ($room_month >= 9 && $room_month <= 10) {
    $chorak = 1;
} elseif ($room_month >= 11 && $room_month <= 12) {
    $chorak = 2;
} elseif ($room_month >= 1 && $room_month <= 3) {
    $chorak = 3;
} elseif ($room_month >= 4 && $room_month <= 5) {
    $chorak = 4;
}

        // Example: Use sanitized data for database queries (actual query not included)
		$query = "INSERT INTO `exam_rooms`(`creator`, `chorak`, `class`, `type`, `timee`, `title`, `fromm`, `till`, `passed`, `room_uc_cels`, `room_password`) VALUES ($teacher_id, $chorak, $room_clas,'$room_type',$room_time,'$room_title','$room_from','$room_till',0,'".json_encode($room_uc_cels)."','$room_password')";
         if(mysqli_query($conn, $query)) {
$response = [
            "success" => true,
            "message" => "Бөлме сәтті құрылды!",
		];
} else {
$response = [
            "success" => false,
            "message" => "Бөлме құруда қате кетті!",
		];
}

        // Send a success response
    } else {
        // Handle invalid or missing input
        $response = [
            "success" => false,
            "message" => "Ақпараттар берілмеді!"
        ];
    }
} else {
    // Handle missing teacher session
    $response = [
        "success" => false,
        "message" => "Сіз жүйеде емессіз!"
    ];
}

// Output response as JSON
header('Content-Type: application/json');
echo json_encode($response);
?>