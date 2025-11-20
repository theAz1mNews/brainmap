<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

if (!isset($_SESSION["teacher_data"]["director_data"])) {
    echo "Ты типа пиздец умный?";
    header("Location: /");
    exit();
}

$sheet_data = $_SESSION['teacher_data']['director_data'];

$school     = (int) $_SESSION["teacher_data"]["teacher_school"];
$teacher_id = (int) $_SESSION["teacher_data"]["teacher_id"];
$subject    = $_SESSION["teacher_data"]["teacher_subject"];
$room_id    = (int) $_SESSION["teacher_data"]["analyze_room"];
$clas       = trim($sheet_data[1][2]);
$chorak     = (int) $sheet_data[1][3];
$s_len      = (int) $sheet_data[1][4];
$d_len      = (int) $sheet_data[1][5];
$dn_len     = (int) $sheet_data[1][6];
$s_b        = $sheet_data[1][7];
$w_2        = (int) $sheet_data[1][8];
$w_3        = (int) $sheet_data[1][9];
$w_4        = (int) $sheet_data[1][10];
$w_5        = (int) $sheet_data[1][11];
$b_s        = (int) $sheet_data[1][12];
$u_l        = (int) $sheet_data[1][13];

require_once("./db.php");

// Check if a record exists
$check = $conn->prepare("SELECT id FROM director_datas WHERE r_id = ? AND class = ?");
$check->bind_param("is", $room_id, $clas);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    // ✅ Update existing record
    $stmt = $conn->prepare("
        UPDATE director_datas SET 
            school=?, 
            t_id=?, 
            subject=?, 
            chorak=?, 
            s_len=?, 
            d_l=?, 
            dn_l=?, 
            s_b=?, 
            w_2=?, 
            w_3=?, 
            w_4=?, 
            w_5=?, 
            b_s=?, 
            ul=?, 
            datee=NOW()
        WHERE r_id=? AND class=?
    ");

    // ✅ 16 placeholders → 16 variables → 16 type chars
    // Types: i = int, s = string
    $stmt->bind_param(
        "iisisiiiissiiiis",
        $school, $teacher_id, $subject, $chorak,
        $s_len, $d_len, $dn_len, $s_b,
        $w_2, $w_3, $w_4, $w_5,
        $b_s, $u_l, $room_id, $clas
    );

} else {
    // 🆕 Insert new record
    $stmt = $conn->prepare("
        INSERT INTO director_datas
        (school, t_id, subject, r_id, class, chorak, s_len, d_l, dn_l,
         s_b, w_2, w_3, w_4, w_5, b_s, ul, datee)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");

    // ✅ 16 placeholders → 16 variables → 16 type chars
    $stmt->bind_param(
        "iisisiiiissiiiii",
        $school, $teacher_id, $subject, $room_id, $clas,
        $chorak, $s_len, $d_len, $dn_len,
        $s_b, $w_2, $w_3, $w_4, $w_5, $b_s, $u_l
    );
}

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

if ($stmt->execute()) {
    unset($_SESSION['teacher_data']['director_data']);
    /*echo "<p style='color:green;'>✅ Данные успешно сохранены или обновлены!</p>";
    header("Refresh:2; url=/");*/
	header("Location: /");
    exit();
} else {
    /*echo "<p style='color:red;'>❌ Ақпаратты енгізуде қате кетті!</p>";
    echo "Error: " . $stmt->error;*/
	echo "Error: Call to callcenter";
}

$check->close();
$stmt->close();
$conn->close();
?>
