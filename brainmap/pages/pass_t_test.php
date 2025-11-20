<?php
session_start();
require_once '../phps/db.php';

if (!isset($_POST['room-id'])) {
    die("Room ID not provided");
}

$room_id = intval($_POST['room-id']);
$fio = $_SESSION["teacher_data"]["teacher_fio"] ?? null;
$subject = $_SESSION["teacher_data"]["teacher_subject"] ?? null;

if (!$fio || !$subject) {
    die("Teacher data not found in session");
}

// Check if this teacher has already passed the test
$check_sql = "
    SELECT correct_answers, total_questions, percent, test_date
    FROM t_test_results
    WHERE fio = ? AND subject = ? AND room_id = ?
    ORDER BY test_date DESC
    LIMIT 1
";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ssi", $fio, $subject, $room_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    // Teacher already passed this test
    $res = $check_result->fetch_assoc();
    echo "<h2>You have already passed this test.</h2>";
    echo "<p><strong>FIO:</strong> " . htmlspecialchars($fio) . "</p>";
    echo "<p><strong>Subject:</strong> " . htmlspecialchars($subject) . "</p>";
    echo "<p><strong>Test Date:</strong> " . htmlspecialchars($res['test_date']) . "</p>";
    echo "<p><strong>Score:</strong> " . htmlspecialchars($res['correct_answers']) . 
         " / " . htmlspecialchars($res['total_questions']) . 
         " (" . htmlspecialchars($res['percent']) . "%)</p>";
    echo "<p style='color:green; font-weight:bold;'>You cannot retake this test.</p>";
    exit;
}

// No previous attempt → load questions
$sql = "SELECT * FROM t_tests WHERE room = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $room_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p>No questions found for this room.</p>";
    exit;
}
?>

<h2>Test Questions (Room <?= htmlspecialchars($room_id) ?>)</h2>
<form action="check_test.php" method="POST">
    <input type="hidden" name="room-id" value="<?= $room_id ?>">

    <?php while ($row = $result->fetch_assoc()): ?>
        <div style="margin-bottom:20px; border:1px solid #ccc; padding:10px;">
            <p><strong>Q<?= $row['id'] ?>:</strong> <?= htmlspecialchars($row['question']) ?></p>
            <?php for ($i = 1; $i <= 6; $i++):
                $ansField = 'answer' . $i;
                if (!empty($row[$ansField])): ?>
                    <label>
                        <input type="checkbox" name="answer[<?= $row['id'] ?>][]" value="<?= $i ?>">
                        <?= htmlspecialchars($row[$ansField]) ?>
                    </label><br>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
    <?php endwhile; ?>

    <button type="submit">Submit Test</button>
</form>
