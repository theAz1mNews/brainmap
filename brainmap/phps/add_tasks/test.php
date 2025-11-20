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
          $question = mysqli_real_escape_string($conn, $data['question']);
          $answer1 = mysqli_real_escape_string($conn, $data['answer1']);
          $answer2 = mysqli_real_escape_string($conn, $data['answer2']);
          $answer3 = mysqli_real_escape_string($conn, $data['answer3']);
          $answer4 = mysqli_real_escape_string($conn, $data['answer4']);
          $true_answer = mysqli_real_escape_string($conn, $data['true_answer']);

            $sql = "INSERT INTO tests (uc_cel_id, question, answer1, answer2, answer3, answer4, answer) 
                    VALUES ('$uc_cel_id', '$question', '$answer1', '$answer2', '$answer3', '$answer4', '$true_answer')";
            
            if (mysqli_query($conn, $sql)) {
              $append_ball_sql = "UPDATE uc_cels SET max_bal = max_bal+1 WHERE id = ".$uc_cel_id;
              
              if (mysqli_query($conn, $append_ball_sql)) {
                    $response = [
                        "success" => true,
                        "message" => "Тапсырма енгізілді!"
                    ];
                } else {
                    $response = [
                        "success" => true,
                        "message" => "Тапсырма енгізілді!"// . mysqli_error($conn)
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