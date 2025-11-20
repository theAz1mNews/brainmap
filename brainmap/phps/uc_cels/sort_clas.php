<?php
session_start();

ini_set('display_errors', 0);

if (isset($_SESSION["teacher_data"])) {
    $postData = file_get_contents('php://input');
    $data = json_decode($postData, true);
    
    require_once('../db.php');

    $clas = mysqli_real_escape_string($conn, $data['clas']);
    $teacher_id = $_SESSION["teacher_data"]["teacher_id"];
	$teacher_subject = $_SESSION["teacher_data"]["teacher_subject"];
    $teacher_school = $_SESSION["teacher_data"]["teacher_school"];
	$usedIdsPlaceholders = $_SESSION["teacher_data"]["used_ids"];
	
	if (!$usedIdsPlaceholders) {
		$usedIdsPlaceholders = "0";
	}
	
    $sql = "SELECT id, code, title, max_bal FROM uc_cels WHERE subject = '$teacher_subject' AND school = $teacher_school AND class = $clas AND id NOT IN ( $usedIdsPlaceholders )";
    $res = mysqli_query($conn, $sql);

    if ($res && $res->num_rows > 0) {
        $uc_cels = [];
        $last_ind = 0;
        while ($row = $res -> fetch_assoc()) {
          $uc_cels[$last_ind] = [
            "id" => $row["id"],
            "code" => $row["code"],
            "title" => $row["title"],
            "ball" => $row["max_bal"],
          ];
          $last_ind++;
        }
        $response = [
            "success" => true,
            "data" => $uc_cels,
			"message" => "Оқу мақсаттар табылды!"
        ];
    } else {
        $response = [
            "success" => false,
            "message" => "Оқу мақсаттар табылмады!"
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