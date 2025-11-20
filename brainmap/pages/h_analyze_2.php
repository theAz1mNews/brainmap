<?php
session_start();

if (!isset($_SESSION['teacher_data']['teacher_file'])) {
    $room_month = intval(date("m"));

    $chorak = 0;
    if ($room_month >= 9 && $room_month <= 10) {
        $chorak = 1;
    } elseif ($room_month >= 11 && $room_month <= 12) {
        $chorak = 2;
    } elseif ($room_month >= 1 && $room_month <= 3) {
        $chorak = 3;
    } elseif ($room_month >= 4 && $room_month <= 5) {
        $chorak = 4;
    }

    $extra = [
        "uc_cels" => $_SESSION["teacher_data"]["h_analyze_cels"],
        "uc_cel_max" => $_POST["uc_max_bal"],
        "class" => preg_replace('/(\d)([А-Яя-я])/', '$1-$2', trim($_SESSION["teacher_data"]["h_analyze_class"], "%")),
        "chorak" => $chorak,
        "subject" => $_SESSION["teacher_data"]["teacher_subject"],
        "max" => array_sum($_POST["uc_max_bal"])
    ];

    $students = [];
    $didnt_students = [];
    $ses_students = $_SESSION["teacher_data"]["h_analyze_students"];
    foreach ($ses_students as $index => $student) {
        if ($_POST["uc_bal_$index"][0] || $_POST["uc_bal_$index"][1]) {
            $students["fio"][] = $student;
            $students["s_b"][] = array_sum($_POST["uc_bal_$index"]);
            $uc_cels = [];
            foreach ($_POST["uc_bal_$index"] as $jndex => $cel_bal) {
                $uc_cels[] = [
                    "max" => intval($_POST["uc_max_bal"][$jndex]),
                    "sum" => intval($cel_bal),
                ];
            }
            $students["uc_cels"][] = $uc_cels;
        } else {
            $didnt_students[] = $student;
        }
    }
    
    $data = [
        "extra" => $extra,
        "students" => $students,
        "didnt_students" => $didnt_students,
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
    <title>CODE-X</title>
    <style>
        body {
            overflow-x: hidden;
        }
        .table_cont {
            width: 100%;
            margin: 2rem 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        table th, table td {
            text-align: center;
        }
        table td {
            min-height: 1rem;
            height: 1rem;
        }

        @media (max-width: 700px) {
            .table_cont {
                overflow-x: auto;
            }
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
    <a href='/phps/left_analyze.php'>Шығу</a>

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