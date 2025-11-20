<?php
session_start();

if (!isset($_SESSION["teacher_data"]["analyze_data"]["lit"])) {
    echo "Ты типа пиздец умный?";
    exit();
}
if (!isset($_SESSION['teacher_data']['teacher_file'])) {
    $room_id = $_SESSION["teacher_data"]["analyze_data"]["room"];
    $class_lit = $_SESSION["teacher_data"]["analyze_data"]["lit"];

    require_once("./phps/db.php");

    $sql = "
        SELECT 
            passed_room.lit, 
            passed_room.timee, 
            passed_room.s_id, 
            passed_room.s_b, 
            passed_room.m_b, 
            passed_room.data, 
            students.id AS student_id, 
            students.fio,
            exam_rooms.chorak,
            exam_rooms.class
        FROM 
            passed_room 
        JOIN 
            students ON passed_room.s_id = students.id 
        JOIN 
            exam_rooms ON passed_room.r_id = exam_rooms.id
        WHERE 
            passed_room.r_id = $room_id 
            AND passed_room.lit = '$class_lit'
    ";
    $res = mysqli_query($conn, $sql);

    $uc_cels_sql = "SELECT room_uc_cels, class FROM exam_rooms WHERE id = $room_id";
    $uc_cels_res = $conn -> query($uc_cels_sql) -> fetch_assoc();
    $clas = $uc_cels_res["class"];
    $uc_cels_res = trim($uc_cels_res["room_uc_cels"], "[]");

    $uc_cels_sql = "SELECT code, title, max_bal FROM uc_cels WHERE id IN ($uc_cels_res)";
    $uc_cels_res = $conn -> query($uc_cels_sql);


    while ($row = $uc_cels_res -> fetch_assoc()) {
        $extra_datas["uc_cels"][] = $row["code"]. " ". $row["title"];
        $extra_datas["uc_cel_max"][] = intval($row["max_bal"]);
    }

    $students = [
        "fio" => [],
        "s_b" => [],
        "uc_cels" => []
    ];

    $student_ids = [];

    while ($row = $res -> fetch_assoc()) {
        if (!isset($extra_datas["class"])) {
            $extra_datas["class"] = $row["class"] . "-" . $row["lit"];
        }
        if (!isset($extra_datas["chorak"])) {
            $extra_datas["chorak"] = intval($row["chorak"]);
        }
        if (!isset($extra_datas["subject"])) {
            $extra_datas["subject"] = $_SESSION["teacher_data"]["teacher_subject"];
        }
        if (!isset($extra_datas["max"])) {
            $extra_datas["max"] = intval($row["m_b"]);
        }

        $student_ids[] = $row["s_id"];
        
        $students["fio"][] = $row["fio"];
        $students["s_b"][] = intval($row["s_b"]);
        
        $grades = json_decode($row["data"], true);
        $student_uc = [];
        foreach ($grades as $key => $extra_grade) { 
            if (isset($extra_grade["max"])) {
                $student_uc[] = [
                    "max" => intval($extra_grade["max"]),
                    "sum" => intval($extra_grade["score"])
                ];
            }
        }

        $students["uc_cels"][] = $student_uc;   
    }

    $school_id = $_SESSION["teacher_data"]["teacher_school"];

    $passeds_id = implode(",", $student_ids);

    $didnt_sql = "SELECT fio FROM students WHERE school_id = $school_id AND clas LIKE '$clas%$class_lit' AND id NOT IN ($passeds_id)";
    $didnt_res = $conn -> query($didnt_sql);
    $conn -> close();

    while ($row = $didnt_res -> fetch_assoc()) {
        $didnt_students[] = $row["fio"];
    }






    $data = [
        "extra" => $extra_datas,
        "students" => $students,
        "didnt_students" => $didnt_students
    ];

    $url = "https://926a9e8c-97ce-4695-9930-9b80ea0017be-00-27036d6db5qo4.pike.replit.dev/analyze";
    $options = [
        'http' => [
            'header'  => "Content-type: application/json\r\n",
            'method'  => 'POST',
            'content' => json_encode($data),
        ],
    ];

    $context  = stream_context_create($options);
    $response = file_get_contents($url, false, $context);

    $responseData = json_decode($response, true);
    $response = $responseData['response'];

    if (!$response["continue"]) {
        echo $response["error"];
        exit();
    }

    $sheet_data = $response['sheets_data'];
    $director_data = $response['director_data'];

    $director_data[0] = array_merge(["ФИО"], $director_data[0]);
    $director_data[1] = array_merge([$_SESSION["teacher_data"]["teacher_fio"]], $director_data[1]);
    
    if (isset($response['filename'])) {
        $filename = $response['filename'];
        $_SESSION['teacher_data']['teacher_file'] = $filename;
        $_SESSION['teacher_data']['director_data'] = $director_data;
        $_SESSION['teacher_data']['sheet_data'] = $sheet_data;
    }
} else {
    $filename = $_SESSION['teacher_data']['teacher_file'];
    $sheet_data = $_SESSION['teacher_data']['sheet_data'];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BrainMap</title>
    <style>
        body {
  font-family: "Inter", Arial, sans-serif;
  background: #f5f6fa;
  color: #333;
}

table {
  border-collapse: collapse;
  width: 100%;
  margin: 40px auto;
  background: #fff;
  box-shadow: 0 4px 12px rgba(0,0,0,0.08);
  border-radius: 12px;
  overflow: hidden;
  transition: all 0.3s ease;
}

thead {
  background: linear-gradient(90deg, #007bff, #00c6ff);
  color: white;
}

th, td {
  padding: 14px 18px;
  text-align: left;
}

th {
  font-weight: 600;
  letter-spacing: 0.5px;
  font-size: 15px;
}

tr {
  border-bottom: 1px solid #eaeaea;
  transition: background 0.3s ease;
}

tr:last-child {
  border-bottom: none;
}

tbody tr:hover {
  background: #f0f8ff;
}

td {
  font-size: 14px;
  color: #444;
}

caption {
  caption-side: top;
  padding: 10px;
  font-size: 18px;
  font-weight: 600;
  color: #222;
}

@media (max-width: 600px) {
  table {
    width: 100%;
    font-size: 13px;
  }

  th, td {
    padding: 10px;
  }
}
		
		a {
  text-decoration: none;
}

button {
  display: inline-block;
  background: linear-gradient(135deg, #007bff, #00b4d8);
  color: #fff;
  font-family: "Inter", Arial, sans-serif;
  font-size: 15px;
  font-weight: 500;
  border: none;
  border-radius: 10px;
  padding: 12px 22px;
  margin: 8px;
  cursor: pointer;
  transition: all 0.25s ease;
  box-shadow: 0 4px 10px rgba(0, 123, 255, 0.25);
}

button:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 14px rgba(0, 123, 255, 0.35);
}

button:active {
  transform: translateY(0);
  box-shadow: 0 3px 8px rgba(0, 123, 255, 0.2);
}

a {
  background: linear-gradient(135deg, #ff4e50, #f9d423);
  color: #fff;
  border-radius: 10px;
  padding: 12px 22px;
  margin: 1rem;
  font-weight: 600;
  transition: all 0.25s ease;
}

a:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 14px rgba(255, 78, 80, 0.35);
}

a:active {
  transform: translateY(0);
  box-shadow: 0 3px 8px rgba(255, 78, 80, 0.25);
}
    </style>
</head>
<body>

    <a href="https://926a9e8c-97ce-4695-9930-9b80ea0017be-00-27036d6db5qo4.pike.replit.dev/download/<?= $filename ?>" download="">
        <button>EXCEL файлын жуктей</button>
    </a>
    <?php if (isset($_SESSION['teacher_data']['director_data'])): ?>
        <a href="/phps/add_director.php">
            <button>
                Әкімшілік парақшасына жіберу
            </button>
        </a>
    <?php endif; ?>
	<br><br>
    <a href='/phps/left_analyze.php' style="margin-top: 3rem;">Шығу</a>

    <?php if (!empty($sheet_data) && is_array($sheet_data)): ?>
        <div class="table_cont">
            <?php foreach ($sheet_data as $sheet_name => $table_html): ?>
                <div class="table_cont">
                    <?= $table_html; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</body>
</html>