<?php

$filter = $_GET['filter'] ?? '';
$search = $_GET['search'] ?? '';

$allowed = ['fio', 'iin', 'date', 'subject', 'school'];
if (!in_array($filter, $allowed)) {
    echo json_encode(["message" => "Invalid filter"]);
    exit();
}

require_once("./db.php"); // Подключение к БД

// Note: Column name can't be a bound parameter, so it's inserted directly (after validation)
$sql = "SELECT fio, iin, date, subject, school, password FROM teachers WHERE $filter LIKE ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(["message" => "SQL prepare failed", "error" => $conn->error]);
    exit();
}

$searchTerm = "%" . $search . "%";
$stmt->bind_param("s", $searchTerm);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
$conn->close();

?>
