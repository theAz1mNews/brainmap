<?php
session_start();

if (!isset($_SESSION["teacher_data"])) {
    echo "Unauthorized access!";
    header("Location: /");
    exit();
}

require_once("../db.php"); // Ensure the database is connected

// Validate and sanitize input
if (!isset($_POST["id"]) || !is_numeric($_POST["id"])) {
    die("Invalid ID");
}

$id = mysqli_real_escape_string($conn, $_POST["id"]);

// Fetch the `room_uc_cels` value
$sql = "SELECT room_uc_cels FROM exam_rooms WHERE id = $id";
$result = $conn->query($sql);

if ($result->num_rows === 0) {
    die("No exam room found.");
}

$cels = trim($result->fetch_assoc()["room_uc_cels"], "[]");

// Sanitize `cels` values for SQL query
$cels_array = array_filter(array_map('intval', explode(',', $cels)));
$cels_list = implode(',', $cels_array);

// Check if there are valid values
if (empty($cels_list)) {
    die("No valid UC cells found.");
}

// Fetch data from all four tables
$tables = ["tests", "multi", "plus","missing_words_questions"];
$data = [];

foreach ($tables as $table) {
    $query = "SELECT * FROM $table WHERE uc_cel_id IN ($cels_list)";
    $result = $conn->query($query);
    
    if ($result) {
        $data[$table] = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $data[$table] = [];
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Data</title>
    <style>
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid black; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h2>Exam Data</h2>

    <?php foreach ($data as $table => $rows): ?>
        <h3><?php echo ucfirst($table); ?> Table</h3>
        <?php if (!empty($rows)): ?>
            <table>
                <tr>
                    <?php foreach (array_keys($rows[0]) as $col): ?>
                        <th><?php echo htmlspecialchars($col); ?></th>
                    <?php endforeach; ?>
                </tr>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($row as $value): ?>
                            <td><?php echo htmlspecialchars($value); ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <p>No data found in <?php echo htmlspecialchars($table); ?>.</p>
        <?php endif; ?>
    <?php endforeach; ?>
</body>
</html>