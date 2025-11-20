<?php 
session_start();

// Uncomment for debugging if needed
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

$passed_id = $_GET["id"];

require_once("../phps/db.php");

$sql = "SELECT * FROM passed_room WHERE id = ?";
$stmt = $conn->prepare($sql);

$list = [];

if ($stmt) {
    // Bind the ID parameter as an integer
    $stmt->bind_param("i", $passed_id);

    // Execute the statement
    $stmt->execute();

    // Get the result
    $result = $stmt->get_result();

    // Fetch and display data
    if ($row = $result->fetch_assoc()) {
        $list = $row;
    } else {
        echo "No record found.";
    }

    // Close the statement
    $stmt->close();
} else {
    echo "Failed to prepare the SQL statement.";
}

$conn->close();

$result_data = $list["res_data"];

if (!isset($result_data)) {

    $score_sum = 0;
    $max_sum = 0;
    $uc_cls = [];
    $student = $_SESSION["student_data"];

    foreach ($student["answers"] as $cel => $arr) {
        $score = 0;
        $max = 0;

        // Test questions
        if (isset($arr["test"])) {
            $test_answers = $arr["test"];
            for ($i = 1; $i <= count($test_answers); $i++) {
                $max++;
                $input = $result_data["test_{$cel}_{$i}"] ?? null;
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
                $input = $result_data["multi_{$cel}_{$i}"] ?? [];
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
            $user_plus = $result_data["plus_{$cel}"] ?? [];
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
            $user_prob = $result_data["prob_{$cel}"] ?? [];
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

    $uc_cls["max"] = $max_sum;
    $uc_cls["score"] = $score_sum;
}

echo "<pre>";
print_r($uc_cls);
echo "</pre>";
?>

<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>CODE-X</title>
	</head>
	<body>
		<?= $_SESSION["passedddd"] ?>
		
		<div class="container">
			<h1>Мәліметтер</h1>

			<h2>Бөлме мәліметтері</h2>
			<div class="tablecontainer">
				<table class="table">
					<tr>
						<th style="text-align: center;">Бөлме коды</th>
						<th style="min-width: 300px; text-align: center;">Мұғалім</th>
						<th style="text-align: center;">Пән</th>
						<th style="text-align: center;">Типі</th>
						<th style="text-align: center;">Тақырып</th>
						<th style="text-align: center;">Уақыт (минут)</th>
						<th style="text-align: center;">Күндер аралығы</th>
						<th style="text-align: center;">Құпия сөз</th>
					</tr>
					<tr>
						<td style="text-align: center;"><?= htmlspecialchars($room_data['id']) ?></td>
						<td style="text-align: center;"><?= htmlspecialchars($teacher_name) ?></td>
						<td style="text-align: center;"><?= htmlspecialchars($teacher_subject) ?></td>
						<td style="text-align: center;"><?= htmlspecialchars($room_data['type']) ?></td>
						<td class="large 1" style="text-align: center;"><?= htmlspecialchars($room_data['title']) ?></td>
						<td style="text-align: center;"><?= htmlspecialchars($room_data['timee']) ?>м</td>
						<td class="large 2" style="text-align: center;"><?= htmlspecialchars($room_data['fromm']) ?><br><?= htmlspecialchars($room_data['till']) ?></td>
						<td style="text-align: center;"><?= htmlspecialchars($room_data['room_password']) ?></td>
					</tr>
				</table>
			</div>

			<h2>Тестілеу мәліметтері</h2>
			<div class="tablecontainer">
				<table class="table">
					<thead>
						<tr>
							<th class="large 1" style="text-align: center;">Оқу мақсаты</th>
							<th>Максимал балл</th>
							<th>Жиналған балл</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($uc_cls as $key => $data): ?>
						<?php if ($key !== "max" && $key !== "score"): ?>
						<tr>
							<td class="large 1"><?= htmlspecialchars($data['title']) ?></td>
							<td style="text-align: center;"><?= htmlspecialchars($data['max']) ?></td>
							<td style="text-align: center;"><?= htmlspecialchars($data['score']) ?></td>
						</tr>
						<?php endif; ?>
						<?php endforeach; ?>
						<tr>
							<th style="text-align: center;">Тестілеу нәтижесі</th>
							<th style="text-align: center;"><?= htmlspecialchars($uc_cls['max']) ?> </th>
							<th style="text-align: center;"><?= htmlspecialchars($uc_cls['score']) ?></th>
						</tr>
					</tbody>
				</table>
			</div>
			<div class="info">
				Тапсыру уақыты: <?= $pass_time ?>
			</div>

			<div class="info">
				Тапсыру күні: <?= htmlspecialchars($current_date) ?>
			</div>
			<a href="/phps/left_room.php">
				Бөлмеден шығу
			</a>
		</div>
	</body>
</html>