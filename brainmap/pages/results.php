<?php
require_once("../phps/db.php");
session_start();

$student = &$_SESSION["student_data"];
$score_sum = 0;
$max_sum = 0;
$uc_cls = [];

// Получение ID из GET
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    die("Неверный ID");
}

// Получение данных из БД
$stmt = $conn->prepare("SELECT res_data FROM passed_room WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Данные не найдены");
}

$row = $result->fetch_assoc();
$res_data = json_decode($row["res_data"], true); // допустим, res_data — это JSON

if (!$res_data) {
    die("Ошибка чтения данных");
}

// Имитация $_POST на основе res_data
$_POST = $res_data;

// Предполагаем, что $student["answers"] уже есть в сессии
foreach ($student["answers"] as $cel => $arr) {
    $score = 0;
    $max = 0;

    // Test questions
    if (isset($arr["test"])) {
        $test_answers = $arr["test"];
        for ($i = 1; $i <= count($test_answers); $i++) {
            $max++;
            $input = $_POST["test_{$cel}_{$i}"] ?? null;
            if ($input !== null && ($input == $test_answers[$i - 1] || $student["user_status"] > 1)) {
                $score++;
            }
        }
    }

    // Multi questions
    if (isset($arr["multi"])) {
        $multi_answers = $arr["multi"];
        for ($i = 1; $i <= count($multi_answers); $i++) {
            $max += strlen($multi_answers[$i - 1]);
            $input = $_POST["multi_{$cel}_{$i}"] ?? [];
            if (!is_array($input)) $input = [$input];
            $tA = $multi_answers[$i - 1];
            $set1 = array_unique(str_split(implode("", $input)));

            $count = count(array_filter(str_split($tA), fn($item) => in_array($item, $set1)));
            if ($student["user_status"] > 1) {
                $score += count($input);
            } else {
                $score += $count;
                $score -= count($input) - $count;
            }
        }
    }

    // Plus questions
    if (isset($arr["plus"])) {
        $plus_answers = $arr["plus"];
        $user_plus = $_POST["plus_{$cel}"] ?? [];
        foreach ($user_plus as $index => $plus) {
            $pc = $plus_answers[$index] ?? null;
            $max++;
            if ($plus == $pc || $student["user_status"] > 1) {
                $score++;
            }
        }
    }

    // Prob questions
    if (isset($arr["prob"])) {
        $prob_answers = $arr["prob"];
        $user_prob = $_POST["prob_{$cel}"] ?? [];
        foreach ($user_prob as $index => $prob) {
            $pc = $prob_answers[$index] ?? null;
            $max++;
            if ($prob == $pc || $student["user_status"] > 1) {
                $score++;
            }
        }
    }

    $uc_cls[strval($cel)] = [
        "title" => $arr["title"],
        "max" => $max,
        "score" => $score
    ];

    $max_sum += $max;
    $score_sum += $score;
}

// Вывод результата или что тебе нужно с этим дальше
echo "Результат: $score_sum из $max_sum";
?>
