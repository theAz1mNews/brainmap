<?php

date_default_timezone_set('Asia/Almaty'); // Set timezone to Almaty

require 'db.php'; // Include the database connection

// Get the current day in English (e.g., Monday, Tuesday, etc.)

$current_day = date('l');

// Set class name (e.g., '9Г' - modify this based on the requirement)

$class_name = '9Г';

// Fetch schedule for the current day

$query = "SELECT schedule FROM schedule WHERE class = ? AND day_of_week = ?";

$stmt = $conn->prepare($query);

$stmt->bind_param("ss", $class_name, $current_day);

$stmt->execute();

$result = $stmt->get_result();

// Start HTML document

?>

<!DOCTYPE html>

<html lang="ru">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Расписание для <?php echo $class_name; ?></title>

    <style>

        body {

            font-family: Arial, sans-serif;

            background-color: #f4f4f4;

            text-align: center;

            margin: 0;

            padding: 20px;

        }

        .container {

            max-width: 600px;

            margin: auto;

            background: white;

            padding: 20px;

            border-radius: 10px;

            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);

        }

        h2 {

            color: #333;

        }

        table {

            width: 100%;

            border-collapse: collapse;

            margin-top: 10px;

        }

        th, td {

            border: 1px solid #ddd;

            padding: 10px;

            text-align: left;

        }

        th {

            background-color: #007bff;

            color: white;

        }

        tr:nth-child(even) {

            background-color: #f9f9f9;

        }

        .no-schedule {

            color: red;

            font-weight: bold;

        }

    </style>

</head>

<body>

    <div class="container">

        <h2>Расписание для класса <?php echo $class_name; ?> на <?php echo $current_day; ?></h2>

        

        <?php

        if ($result->num_rows > 0) {

            $row = $result->fetch_assoc();

            $schedule = json_decode($row['schedule'], true);

            echo "<table>";

            echo "<tr><th>Время начала</th><th>Время конца</th><th>Предмет</th><th>Учитель</th></tr>";

            foreach ($schedule as $lesson) {

                echo "<tr>";

                echo "<td>{$lesson['start_time']}</td>";

                echo "<td>{$lesson['end_time']}</td>";

                echo "<td>{$lesson['subject']}</td>";

                echo "<td>{$lesson['teacher']}</td>";

                echo "</tr>";

            }

            echo "</table>";

        } else {

            echo "<p class='no-schedule'>Нет расписания на сегодня.</p>";

        }

        $stmt->close();

        $conn->close();

        ?>

    </div>

</body>

</html>