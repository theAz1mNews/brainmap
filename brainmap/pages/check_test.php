<?php
session_start();
require_once '../phps/db.php';

if (!isset($_POST['room-id'])) {
    die("Room ID missing");
}

$room_id = intval($_POST['room-id']);
$user_answers = $_POST['answer'] ?? [];

$sql = "SELECT * FROM t_tests WHERE room = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $room_id);
$stmt->execute();
$result = $stmt->get_result();

$total = 0;
$correct_count = 0;

echo "<h2>Test Results (Room $room_id)</h2>";

while ($row = $result->fetch_assoc()) {
    $id = $row['id'];
    $question = htmlspecialchars($row['question']);
    $total++;
    
    // Parse correct answers (e.g., "26" -> [2, 6])
    $correct_answers = str_split(preg_replace('/[^1-6]/', '', $row['t_answers']));
    $correct_answers = array_map('intval', $correct_answers);
    
    // User answers (may be empty)
    $user_selected = isset($user_answers[$id]) ? array_map('intval', $user_answers[$id]) : [];

    // Determine correctness: all correct and no extra
    sort($correct_answers);
    sort($user_selected);
    $is_correct = ($correct_answers === $user_selected);
    if ($is_correct) $correct_count++;

    echo "<div style='margin-bottom:20px; border:1px solid #ccc; padding:10px;'>";
    echo "<p><strong>Q$id:</strong> $question</p>";

    // Display answers with colors
    for ($i = 1; $i <= 6; $i++) {
        $ansField = 'answer' . $i;
        if (empty($row[$ansField])) continue;

        $text = htmlspecialchars($row[$ansField]);
        $style = '';

        $is_correct_answer = in_array($i, $correct_answers);
        $is_user_selected = in_array($i, $user_selected);

        if ($is_correct_answer && $is_user_selected) {
            // ✅ Correctly chosen
            $style = "background-color:#b2fab4;";
        } elseif ($is_user_selected && !$is_correct_answer) {
            // ❌ Wrongly chosen
            $style = "background-color:#f5b2b2;";
        } elseif ($is_correct_answer && !$is_user_selected) {
            // ✅ Missed correct answer
            $style = "background-color:#d6ffd6;";
        }

        $mark = $is_user_selected ? "☑️" : "⬜️";
        echo "<div style='padding:3px; $style'>$mark $text</div>";
    }

    echo "</div>";
}

$percent = $total > 0 ? round(($correct_count / $total) * 100, 2) : 0;

// Save results
$fio = $_SESSION["teacher_data"]["teacher_fio"] ?? "Unknown";
$subject = $_SESSION["teacher_data"]["teacher_subject"] ?? "Unknown";

$insert = $conn->prepare("
    INSERT INTO t_test_results (fio, subject, room_id, correct_answers, total_questions, percent)
    VALUES (?, ?, ?, ?, ?, ?)
");
$insert->bind_param("ssiiid", $fio, $subject, $room_id, $correct_count, $total, $percent);
$insert->execute();

$sql = "UPDATE `t_test_rooms` SET `passed` = `passed` + 1 WHERE `id` = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $room_id);
$stmt->execute();

echo "<h3>Result Summary</h3>";
echo "<p><strong>FIO:</strong> $fio</p>";
echo "<p><strong>Subject:</strong> $subject</p>";
echo "<p><strong>Correct Questions:</strong> $correct_count / $total</p>";
echo "<p><strong>Score:</strong> $percent%</p>";

echo "<a href='/'>Log out</a>";

$conn->close();
?>
