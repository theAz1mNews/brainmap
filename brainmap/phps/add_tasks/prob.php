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

    if ($check_res && mysqli_num_rows($check_res) > 0) {
        $creator = mysqli_fetch_assoc($check_res)["creator"];

        if ($creator == $_SESSION["teacher_data"]["teacher_id"] || true) {
            $question = mysqli_real_escape_string($conn, $data['question']);
            $inputs = $data["inputs"] ?? [];
            $extras = $data["extras"] ?? [];
            $ball = 0;
            $type = 0;
            $result_json = [
    "question" => $question,
    "word" => [],
    "extra" => []
];

foreach ($extras as $index => $extra) {
    $extra_v = mysqli_real_escape_string($conn, $extra);
    if ($extra_v == "word") {
        $ball++;
    } elseif ($type == 0) {
        $type = 1;
    }
    if (isset($inputs[$index])) {
        $result_json[$extra_v][] = mysqli_real_escape_string($conn, $inputs[$index]);
    }
}

            $result_json = mysqli_real_escape_string($conn, json_encode($result_json));

            $sql = "INSERT INTO missing_words_questions (uc_cel_id, type, data, ball) 
                    VALUES ('$uc_cel_id', '$type', '$result_json', '$ball')";

            if (mysqli_query($conn, $sql)) {
                $append_ball_sql = "UPDATE uc_cels SET max_bal = max_bal + $ball WHERE id = '$uc_cel_id'";

                if (mysqli_query($conn, $append_ball_sql)) {
                    $response = [
                        "success" => true,
                        "message" => "Тапсырма енгізілді!"
                    ];
                } else {
                    $response = [
                        "success" => true,
                        "message" => "Тапсырма енгізілді!"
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
    $conn->close();
} else {
    $response = [
        "success" => false,
        "message" => "Сіз жүйеде емессіз!"
    ];
}

header('Content-Type: application/json');
echo json_encode($response);
?>