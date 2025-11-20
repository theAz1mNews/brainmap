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

        $test_id = mysqli_real_escape_string($conn, $data['id']);
        $question_text = mysqli_real_escape_string($conn, $data['question']);
        $answers = $data['answers']; // Array of 6 answers
        $correctAnswers = $data['checkeds']; // Array of selected correct answers

        if ($test_id && $question_text && is_array($answers) && count($answers) === 6 && is_array($correctAnswers)) {
            
            // Convert correct answers array (e.g., ["3", "5", "6"]) to a concatenated string "356"
            $correctAnswersString = mysqli_real_escape_string($conn, implode("", $correctAnswers));
			
			//header('Content-Type: application/json');
			//echo json_encode([
			//	"message" => count($answers[0])
			//]);
        //mysqli_close($conn);
			//exit();

            // Prepare update query
            $update_query = "
                UPDATE multi 
                SET question = '$question_text', 
                    answer1 = '" . mysqli_real_escape_string($conn, $answers[0]["answerText"]) . "', 
                    answer2 = '" . mysqli_real_escape_string($conn, $answers[1]["answerText"]) . "', 
                    answer3 = '" . mysqli_real_escape_string($conn, $answers[2]["answerText"]) . "', 
                    answer4 = '" . mysqli_real_escape_string($conn, $answers[3]["answerText"]) . "', 
                    answer5 = '" . mysqli_real_escape_string($conn, $answers[4]["answerText"]) . "', 
                    answer6 = '" . mysqli_real_escape_string($conn, $answers[5]["answerText"]) . "', 
                    answers = '$correctAnswersString'
                WHERE id = $test_id;
            ";
            
            if (mysqli_query($conn, $update_query)) {
                $response = [
                    "success" => true,
                    "message" => "Тест жаңартылды!"
                ];
            } else {
                error_log("MySQL Error: " . mysqli_error($conn)); // Log error
                $response = [
                    "success" => false,
                    "message" => "Қателік орын алды: " . mysqli_error($conn)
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
