<?php
session_start();

if (!isset($_SESSION["teacher_data"]["h_analyze_uc_cels"])) {
    echo "Ты типа пиздец умный?";
    exit();
}

if (!isset($_SESSION['teacher_data']['teacher_file'])) {
    if (!isset($_SESSION["teacher_data"]["h_analyze_cels"])) {

    $class = ($_SESSION["teacher_data"]["h_analyze_class"]);
    $class = trim($_SESSION["teacher_data"]["h_analyze_class"], "%");
	
    require_once("./phps/db.php");

    $school_id = $_SESSION["teacher_data"]["teacher_school"];

    $sql = "SELECT fio FROM students  WHERE school_id = $school_id AND clas LIKE '$class'";
    $res = mysqli_query($conn, $sql);

    $uc_cels_res = trim(json_encode($_SESSION["teacher_data"]["h_analyze_uc_cels"]), "[]");

    $uc_cels_sql = "SELECT code, title, max_bal FROM uc_cels WHERE id IN ($uc_cels_res)";
    $uc_cels_res = $conn -> query($uc_cels_sql);


    while ($row = $uc_cels_res -> fetch_assoc()) {
        $uc_cels[] = $row["code"]. " ". $row["title"];
    }

    $students = [];

    while ($row = $res -> fetch_assoc()) {
        $students[] = $row["fio"];   
    }

    $_SESSION["teacher_data"]["h_analyze_cels"] = $uc_cels;
    $_SESSION["teacher_data"]["h_analyze_students"] = $students;
} else {
    $uc_cels = $_SESSION["teacher_data"]["h_analyze_cels"];
    $students = $_SESSION["teacher_data"]["h_analyze_students"];
    $class = trim($_SESSION["teacher_data"]["h_analyze_class"], "%");
    }

} else {
    require_once("./pages/h_analyze_2.php");
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CODE-X</title>
    <style>
        * {
            font-size: clamp(.7rem, 1rem, 1.3rem);
        }
        .table_cont {
            width: 100%;
            overflow-x: hidden;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }

        table td, table th {
            padding: .5rem;
        }

        .cnr {
            text-align: center;
        }
        
        @media (max-width: 700px) {
            .table_cont {
                overflow-x: auto;
            }
            table {
                min-width: 100%;
            }
            .fio {
                min-width: 100vw;
            }
        }
    </style>
</head>
<body>
<form action="./pages/h_analyze_2.php" method="post">

<input type="submit" value="Есептеу">
<a href="/phps/left_analyze.php">Шығу</a>
<br>
<br>
<div>
    СЫНЫП : <?= $class ?>
</div>

<div class="warning">
    <label style="color: red;">Максимал балл енгізілмеді!</label>
</div>

<br>

<div class="table_cont">
<table border="1">
    <tr>
        <th>ID</th>
        <th class="fio">ФИО</th>
        <th>Жалпы балл</th>
        <?php foreach ($uc_cels as $uc_cel): ?>
            <th><?= $uc_cel ?></th>
        <?php endforeach; ?>
    </tr>
    <tr>
        <td></td>
        <td></td>
        <td class="cnr" id="max_bal">0</td>
        <?php foreach ($uc_cels as $uc_cel): ?>
            <td>
                <input class="cnr uc_max_bal_" required type="number" name="uc_max_bal[]" placeholder="Максимал балл" onchange="displayMaxBall(this)" onkeyup="displayMaxBall(this)">
            </td>
        <?php endforeach; ?>
    </tr>
    <?php foreach ($students as $index => $student): ?>
        <tr>
            <td class="cnr">
                <?= $index + 1 ?>
            </td>
            <td>
                <?= $student ?>
            </td>
            <td>
                <div class="sum_bal_f cnr">
                    Орындамаған
                </div>
            </td>
            <?php foreach ($uc_cels as $uc_cel): ?>
                <td>
                    <input class="cnr uc_bal_<?= $index ?>" type="number" name="uc_bal_<?= $index ?>[]" placeholder="Оқушының балы" onkeyup="sumUcCelBall(<?= $index ?>)" onchange="sumUcCelBall(<?= $index ?>)">
                </td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
</table>

    </div>
</form>

<script>
    <?php require_once("./scripts/h_analyze.js"); ?>
</script>

</body>
</html>