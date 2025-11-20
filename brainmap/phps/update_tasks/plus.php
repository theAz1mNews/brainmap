<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 'On');
ini_set('log_errors', 'On');
ini_set('error_log', __DIR__ . '/php-error.log');
ini_set('display_errors', 0);

if (isset($_SESSION["teacher_data"])) {

    $postData = file_get_contents('php://input');
    $data = json_decode($postData, true);
    
    if ($data) {
        require_once("../db.php");

        $answers = $data['answers'];
		$test_id = $data['id'];

        if (count($answers) === 9) {
            
            $update_query = "
                UPDATE plus 
                SET
                    text = '" .      mysqli_real_escape_string($conn, $answers[0]) . "',
                    question1 = '" . mysqli_real_escape_string($conn, $answers[1]) . "',
                    answer1 = '" .   mysqli_real_escape_string($conn, $answers[2]) . "',
                    question2 = '" . mysqli_real_escape_string($conn, $answers[3]) . "',
                    answer2 = '" .   mysqli_real_escape_string($conn, $answers[4]) . "',
                    question3 = '" . mysqli_real_escape_string($conn, $answers[5]) . "',
                    answer3 = '" .   mysqli_real_escape_string($conn, $answers[6]) . "',
                    question4 = '" . mysqli_real_escape_string($conn, $answers[7]) . "',
                    answer4 = '" .   mysqli_real_escape_string($conn, $answers[8]) . "'
                WHERE id = $test_id;
            ";
            
            if (mysqli_query($conn, $update_query)) {
                $response = [
                    "success" => true,
                    "message" => "Сұрақ жаңартылды!"
                ];
            } else {
                error_log("MySQL Error: " . mysqli_error($conn)); // Log error
                $response = [
                    "success" => false,
                    "message" => "Қателік орын алды!"// . mysqli_error($conn)
                ];
            }
            
        } else {
            error_log("Invalid data received: " . json_encode($data));
            $response = [
                "success" => false,
                "message" => "Барлық деректер дұрыс енгізілмеген!"
            ];
        }
        
        mysqli_close($conn);
    } else {
        error_log("Invalid JSON input received.");
        $response = [
            "success" => false,
            "message" => "Жарамсыз деректер келді!"
        ];
    }

} else {
    error_log("Unauthorized access attempt.");
    $response = [
        "success" => false,
        "message" => "Сіз жүйеде емессіз!"
    ];
}

header('Content-Type: application/json');
echo json_encode($response);
?>
