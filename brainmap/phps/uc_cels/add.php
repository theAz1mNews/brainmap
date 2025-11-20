<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

ini_set('display_errors', 0);

$response = [];

if (isset($_SESSION["teacher_data"])) {
    $postData = file_get_contents('php://input');
    $data = json_decode($postData, true);

    // Check if the necessary data is provided
    if (empty($data["title"])) {
        $response = [
            "success" => false,
            "message" => "Тақырып енгізілмеді!"
        ];
    } else {
        require_once('../db.php');
        
        // Get teacher's data from session
        $teacher_id = $_SESSION["teacher_data"]["teacher_id"];
        $teacher_subject = $_SESSION["teacher_data"]["teacher_subject"];
        $teacher_school = $_SESSION["teacher_data"]["teacher_school"];

        // Process the title and extract components
        $uc_cel = $data["title"];
        $parts = explode(" ", $uc_cel);
        $code = $parts[0];  // First part as code
        $clas = explode(".", $code)[0]; // Assuming 'class' is the rest of the parts
        $chorak = explode(".", $code)[1]; // Assuming 'class' is the rest of the parts
        $title = implode(" ", array_slice($parts, 1)); // Title is the rest of the string after the first part

        // Sanitize input to prevent SQL injection
        
        $clas = mysqli_real_escape_string($conn, $clas);
        $chorak = mysqli_real_escape_string($conn, $chorak);
        $code = mysqli_real_escape_string($conn, $code);
        $title = mysqli_real_escape_string($conn, $title);

        // Check if the record already exists
        $check_sql = "SELECT COUNT(*) AS count FROM uc_cels WHERE code = '$code' AND creator = $teacher_id";
        $result = mysqli_query($conn, $check_sql);
        $row = mysqli_fetch_assoc($result);

        if ($clas > 12 || $clas < 0) {
            // If the record exists, return a message
            $response = [
                "success" => false,
                "message" => "Оқу мақсатының сыныбы қате енгізілді!"
            ];
        } elseif ($chorak > 10000 || $chorak < 0) {
            // If the record exists, return a message
            $response = [
                "success" => false,
                "message" => "Оқу мақсатының тоқсандыгы қате енгізілді!"
            ];
        } elseif ($row['count'] > 1) {
            // If the record exists, return a message
            $response = [
                "success" => false,
                "message" => "Оқу мақсатының коды енгізілген!"
            ];
        } else {
            // Insert the data if no duplicate is found
            $sql = "INSERT INTO uc_cels (creator, class, school, subject, code, title, text, multi, max_bal)
                    VALUES ($teacher_id, $clas, $teacher_school, '$teacher_subject', '$code', '$title', '', '', 0)";
            
            if (mysqli_query($conn, $sql)) {
                // Get the ID of the inserted row
                $inserted_id = mysqli_insert_id($conn);

                $response = [
                    "success" => true,
                    "message" => "Оқу мақсаты енгізілді!",
                    "inserted_id" => $inserted_id // Include the inserted ID in the response
                ];
            } else {
                $response = [
                    "success" => false,
                    "message" => "Оқу мақсат енгізуде қате кетті!". mysqli_error($conn)
                ];
            }
        }

        $conn->close();
    }
} else {
    // Return error if the session is not valid
    $response = [
        "success" => false,
        "message" => "Сіз жүйеде емессіз!"
    ];
}

header('Content-Type: application/json');
echo json_encode($response);
?>