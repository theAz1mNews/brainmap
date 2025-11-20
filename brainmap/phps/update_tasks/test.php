<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 'On');
ini_set('log_errors', 'On');
ini_set('error_log', '/php-error.log');

ini_set('display_errors', 0);

if (isset($_SESSION["teacher_data"])) {

    $postData = file_get_contents('php://input');
    $data = json_decode($postData, true);
    
    if ($data) {
        require_once("../db.php");

        $test_id = mysqli_real_escape_string($conn, $data['id']);
        $question_text = mysqli_real_escape_string($conn, $data['question']);
        $selected_answer = mysqli_real_escape_string($conn, $data['answer']);
        $answers = $data['answers'];
        
        if ($test_id && $question_text && isset($selected_answer) && is_array($answers)) {
            
            $update_query = "
                UPDATE tests 
                SET question = '$question_text', 
                    answer1 = '" . mysqli_real_escape_string($conn, $answers[0]) . "', 
                    answer2 = '" . mysqli_real_escape_string($conn, $answers[1]) . "', 
                    answer3 = '" . mysqli_real_escape_string($conn, $answers[2]) . "', 
                    answer4 = '" . mysqli_real_escape_string($conn, $answers[3]) . "', 
                    answer = '$selected_answer'
                WHERE id = $test_id;
            ";
            
            if (mysqli_query($conn, $update_query)) {
                $response = [
                    "success" => true,
                    "message" => "Тест жаңартылды!"
                ];
            } else {
                $response = [
                    "success" => false,
                    "message" => "Қателік орын алды: " . mysqli_error($conn)
                ];
            }
            
        } else {
            $response = [
                "success" => false,
                "message" => "Барлық деректер дұрыс енгізілмеген!"
            ];
        }
        
        mysqli_close($conn);
    } else {
        $response = [
            "success" => false,
            "message" => "Жарамсыз деректер келді!"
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
