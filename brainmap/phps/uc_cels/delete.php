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
        
        if ($creator == $_SESSION["teacher_data"]["teacher_id"]) {
        
            $sql = "DELETE FROM `uc_cels` WHERE id = $uc_cel_id";
            
            if (mysqli_query($conn, $sql)) {
              $response = [
                    "success" => true,
                    "message" => "Сәтті жойылды!"
                ];
            } else {
                $response = [
                    "success" => false,
                    "message" => "Оқу мақсатын жоюда зате кетті!"// . mysqli_error($conn)
                ];
            }
        } else {
            $response = [
                "success" => false,
                "message" => "Бұл сіздің оқу мазсатыңыз емес!"
            ];
        }
    } else {
        $response = [
            "success" => false,
            "message" => "Озу мақсаты табылмады!"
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