<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION["teacher_data"])) {
	echo "ты типа пиздец умный?";
	exit();
}

require_once('./phps/db.php');

$teacher_data = $_SESSION['teacher_data'];

$iin = $teacher_data['iin'];

$teacher_extra_data_sql = "SELECT * FROM teachers WHERE iin = ?";
if ($stmt = $conn->prepare($teacher_extra_data_sql)) {
	$stmt->bind_param("s", $iin);
	$stmt->execute();
	$result = $stmt->get_result();
	$teacher_extra_data_list = $result->fetch_assoc() ?: [];
	$stmt->close();
} else {
	die("Error preparing teacher query: " . $conn->error);
}

$teacher_id = $teacher_extra_data_list['id'];

$_SESSION["teacher_data"]["teacher_id"] = $teacher_id;
$_SESSION["teacher_data"]["teacher_fio"] = $teacher_extra_data_list['fio'];
$_SESSION["teacher_data"]["teacher_school"] = $teacher_extra_data_list['school'];
$_SESSION["teacher_data"]["teacher_subject"] = $teacher_extra_data_list['subject'];

$allowedIds = '';
$allowedIdsSql = "SELECT * FROM exam_rooms WHERE creator = ?";
$rooms = [];
if ($stmt = $conn->prepare($allowedIdsSql)) {
	$stmt->bind_param("i", $teacher_id);
	$stmt->execute();
	$result = $stmt->get_result();
	while ($allowedIdsRes = $result->fetch_assoc()) {
		$roomsetts = $allowedIdsRes;
		$roomsetts["room_uc_cels"] = isset($allowedIdsRes['room_uc_cels']) ? trim($allowedIdsRes['room_uc_cels'], '[]') : '';
		$rooms[] = $roomsetts;
	}
	$stmt->close();
} else {
	die("Error preparing allowed IDs query: " . $conn->error);
}

$uc_cels_list = [];
$uccelslistindex = 0;
$usedIdsArray = [0];
if ( $rooms ) {
	for ( $i = 0; $i < count($rooms); $i++ ) {
		$allowedIdsArray = explode(',', $rooms[$i]["room_uc_cels"]);
		$placeholders = implode(',', array_fill(0, count( $allowedIdsArray ), '?'));
		$usedIdsArray = array_merge($usedIdsArray, $allowedIdsArray);
		$uc_cels_sql = "SELECT * FROM uc_cels WHERE id IN ($placeholders)";
		if ($stmt = $conn->prepare($uc_cels_sql)) {
			$uc_cels_list[$uccelslistindex] = [];
			$stmt->bind_param(str_repeat('i', count( $allowedIdsArray )), ...$allowedIdsArray);
			$stmt->execute();
			$result = $stmt->get_result();
			while ($row = $result->fetch_assoc()) {
				$uc_cels_list[$uccelslistindex][] = $row;
			}
			$stmt->close();
			$uccelslistindex++;
		} else {
			die("Error preparing uc_cels query: " . $conn->error);
		}
	}
}

$userUcCels = [];
$usedIdsPlaceholders = implode(',', array_fill(0, count($usedIdsArray), '?'));

$userUcCelsSql = "SELECT * FROM uc_cels WHERE creator = $teacher_id AND id NOT IN (" . implode(', ', $usedIdsArray) . ")";

$userUcCelsRes = $conn -> query($userUcCelsSql);

$userUcCels = [];

while ($row = $userUcCelsRes -> fetch_assoc()) {
	$userUcCels[] = $row;
}



$_SESSION["teacher_data"]["used_ids"] = implode(',', $usedIdsArray);

?>


<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>BrainMap</title>
		<style>
			<?php require_once("./elements/logo/logo.css"); ?>
			<?php require_once("./styles/teacher.css"); ?>
		</style>
	</head>
	<body>
		<header>
			<?php require_once("./elements/logo/logo.html"); ?>
			<div class="header-menu">
				<a href="#" onclick="openModal(9)">Оқу мақсаттар</a>
				<a href="#" onclick="openModal(5)">Бөлмелер</a>
				<a href="#" onclick="openModal3(1)">Тест тапсыру</a>
				<a href="#" onclick="openModal(7)">Профиль</a>
				<a href="/phps/log-out.php">Шығу</a>
			</div>
			<button class="menu-btn" onclick="toggleMenu(1)">☰</button>
		</header>

		<textarea id="page_code" disabled></textarea>

		<!-- Side Menu -->
		<div id="sideMenu" class="sidemenuOverlay">
			<div class="side-menu">
				<div class="menu-profile" onclick="openModal(7)">
					<h3>
						<?php echo $teacher_extra_data_list["fio"] ?>
					</h3>
					<div>
						<p>
							<?php echo $teacher_extra_data_list["iin"] ?>
						</p>
					</div>
				</div>
				<a href="#" onclick="openModal(9)">Оқу мақсаттар</a>
				<a href="#" href="#" onclick="openModal(5)">Бөлмелер</a>
				<a href="#" onclick="openModal3(1)">Тест тапсыру</a>
				<a href="#" onclick="openModal(7)">Профиль</a>
				<a href="/phps/log-out.php">Шығу</a>
			</div>
		</div>

		<!-- Modals -->
		<div id="modal1" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(1)">x</p>
				</div>
				<button onclick="openModal(2)">Тест сұрағы</button>
				<button onclick="openModal(3)">Көп жауапты тест</button>
				<button onclick="openModal(4)">Салыстыру</button>
				<button onclick="openModal(-1)">Қалдырылған сөздер</button>
			</div>
		</div>
		<div id="modal2" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(2)">x</p>
				</div>
				<div>
					<div class="test_question_div">
						<h2>Тест сұрағы</h2>
						<textarea class="test_question_task"  placeholder="Тест сұрағы ..."></textarea>
					</div>
					<div class="test_answer_div">
						<label>
							<input type="radio" name="test-true" class="test-true">
						</label>
						<textarea class="test_question_task"  placeholder="Тест жауабы ..."></textarea>
					</div>
					<div class="test_answer_div">
						<label>
							<input type="radio" name="test-true" class="test-true">
						</label>
						<textarea class="test_question_task"  placeholder="Тест жауабы ..."></textarea>
					</div>
					<div class="test_answer_div">
						<label>
							<input type="radio" name="test-true" class="test-true">
						</label>
						<textarea class="test_question_task"  placeholder="Тест жауабы ..."></textarea>
					</div>
					<div class="test_answer_div">
						<label>
							<input type="radio" name="test-true" class="test-true">
						</label>
						<textarea class="test_question_task" placeholder="Тест жауабы ..."></textarea>
					</div>
					<button onclick="addNewTestQuestion(this)">Енгізу</button>
				</div>
			</div>
		</div>
		<div id="modal3" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(3)">x</p>
				</div>
				<div>
					<h2>Тест сұрағы</h2>
					<div class="test_question_div">
						<textarea class="multi_elements"  placeholder="Тест сұрағы ..."></textarea>
					</div>
					<div class="test_answer_div">
						<input type="checkbox" class="multi_true_answers">
						<textarea class="multi_elements" placeholder="Тест жауабы ..."></textarea>
					</div>
					<div class="test_answer_div">
						<input type="checkbox" class="multi_true_answers">
						<textarea class="multi_elements" placeholder="Тест жауабы ..."></textarea>
					</div>
					<div class="test_answer_div">
						<input type="checkbox" class="multi_true_answers">
						<textarea class="multi_elements" placeholder="Тест жауабы ..."></textarea>
					</div>
					<div class="test_answer_div">
						<input type="checkbox" class="multi_true_answers">
						<textarea class="multi_elements" placeholder="Тест жауабы ..."></textarea>
					</div>
					<div class="test_answer_div">
						<input type="checkbox" class="multi_true_answers">
						<textarea class="multi_elements" placeholder="Тест жауабы ..."></textarea>
					</div>
					<div class="test_answer_div">
						<input type="checkbox" class="multi_true_answers">
						<textarea class="multi_elements" placeholder="Тест жауабы ..."></textarea>
					</div>
					<button onclick="addNewMultiQuestion(this)">Енгізу</button>
				</div>
			</div>
		</div>
		<div id="modal4" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(4)">x</p>
				</div>
				<h2>Салыстыру</h2>
				<div>
					<textarea style="border-radius: .5rem;" class="plus_inputs" placeholder="Сұрақ енгізінгіз ..."></textarea>
				</div>
				<div>
					<textarea class="plus_inputs" placeholder="Сұрақ ..."></textarea>
					<textarea class="plus_inputs" placeholder="Жауап ..."></textarea>
				</div>
				<div>
					<textarea class="plus_inputs" placeholder="Сұрақ ..."></textarea>
					<textarea class="plus_inputs" placeholder="Жауап ..."></textarea>
				</div>
				<div>
					<textarea class="plus_inputs" placeholder="Сұрақ ..."></textarea>
					<textarea class="plus_inputs" placeholder="Жауап ..."></textarea>
				</div>
				<div>
					<textarea class="plus_inputs" placeholder="Сұрақ ..."></textarea>
					<textarea class="plus_inputs" placeholder="Жауап ..."></textarea>
				</div>
				<button onclick="addNewPlussQuestion(this)">Енгізу</button>
			</div>
		</div>
		<div id="modal-1" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(-1)">x</p>
				</div>
				<h2>Қалдырылған сөздер</h2>
				<textarea class="prob_task_question" placeholder="Тапсырманың тексті"></textarea>
				<div id="prob-answers"></div>
				<div class="buttons-field-1">
					<button onclick="addProbAnswer()">Жауап қосу</button>
					<button onclick="addNewProbQuestion(this)">Енгізу</button>
				</div>
			</div>
		</div>
		<div id="modal5" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(5)">x</p>
				</div>
				<?php if($rooms):?>
				<div class="my_rooms">
					<table border="1" class="my_room">
						<tr>
							<th>Бөлме коды</th>
							<th>Тоқсан</th>
							<th>Сынып</th>
							<th>Type</th>
							<th>Тақырып</th>
							<th>Басталуы</th>
							<th>Аяқталуы</th>
							<th>Тапсырғандар</th>
							<th>Құпия сөз</th>
							<th>Оқу мақсаттар</th>
							<th>PDF форматта жүктеу</th>
						</tr>
						<?php foreach ($rooms as $room):?>
						<tr>
							<td><?= $room["id"] ?></td>
							<td><?= $room["chorak"] ?></td>
							<td><?= $room["class"] ?></td>
							<td><?= $room["type"]." ".$room["timee"]."m" ?></td>
							<td><?= $room["title"] ?></td>
							<td><?= $room["fromm"] ?></td>
							<td><?= $room["till"] ?></td>
							<td>
								<?php if ($room["passed"] != 0): ?>
								<button onclick="downloadPassedStudents(this, <?= $room["id"] ?>)">
									<?= $room["passed"] ?> (Көру)
								</button>
								<?php else: ?>
								<?= $room["passed"] ?>
								<?php endif; ?>
							</td>
							<td><?= $room["room_password"] ?></td>
							<td>
								<button onclick="editRoomUcCels(<?= $room["id"] ?>)">Көру</button>
							</td>
							<td>
								<button onclick="viewPDFexam(<?= $room["id"] ?>)">Көру</button>
							</td>
						</tr>
						<?php endforeach; ?>
					</table>
				</div>
				<?php endif; ?>
				<button onclick="openModal(-2)">Қолдан енгізу</button>
				<button style="margin-top: 2rem;" onclick="openModal(11)">Бөлме қосу</button>
			</div>
		</div>
		<div id="modal-2" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(-2)">x</p>
				</div>
				<div class="h_insert">
					<div class="h_selects">
						<select id="h-class-int">
							<option value="">Сынып</option>
							<option value="1">1</option>
							<option value="2">2</option>
							<option value="3">3</option>
							<option value="4">4</option>
							<option value="5">5</option>
							<option value="6">6</option>
							<option value="7">7</option>
							<option value="8">8</option>
							<option value="9">9</option>
							<option value="10">10</option>
							<option value="11">11</option>
							<option value="12">12</option>
						</select>
						<select id="h-class-lit">
							<option value="">Литер</option>
							<option value="А">А</option>
							<option value="Ә">Ә</option>
							<option value="Б">Б</option>
							<option value="В">В</option>
							<option value="Г">Г</option>
							<option value="Д">Д</option>
							<option value="Е">Е</option>
						</select>
						<button onclick="downloadHUcCels(this)">Көру</button>
					</div>
					<div class="h_tables">
						<div class="edit_uc_cels_table_header">
							<label>Тақырып</label>
							<label>Балл</label>
						</div>
						<div id="h-insert-uc-cels"></div>
					</div>
				</div>
			</div>
		</div>
		<div id="modal6" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(6)">x</p>
				</div>
				<div class="edit_uc_cels_table_header">
					<label>Тақырып</label>
					<label>Балл</label>
				</div>
				<?php $room_id = 0; foreach($rooms as $room): ?>
				<div class="edit_uc_cels_table editUcCelTable"
					 id="editRoomUcCelsTable<?= $room["id"] ?>">
					<?php foreach ($uc_cels_list[$room_id] as $ucccel): ?>
					<div class="edit_uc_cels_table_body"
						 onclick="openModal2(<?= $ucccel["id"] ?>, event); creatorBtns()">
						<label><?= "<label>".$ucccel["code"]."</label> ".$ucccel["title"] ?></label>
						<label><?= $ucccel["max_bal"] ?></label>
					</div>
					<?php endforeach;?>
					<?php $room_id++ ?>
				</div>
				<?php endforeach;?>
				<!--<div class="buttons-field">
  <button onclick="openModal(8)">Add</button>
 </div>-->
			</div>
		</div>

		<div id="modal7" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(7)">x</p>
				</div>
				<div class="profile-container">
					<div class="profile-header">
						<h2>Профиль</h2>
					</div>

					<div class="profile-section">
						<label for="full-name">ФИО</label>
						<p id="full-name"><?= $teacher_extra_data_list["fio"] ?></p>

						<label for="iin">ИНН</label>
						<p id="iin"><?= $teacher_extra_data_list["iin"] ?></p>

						<label for="subject">Пән</label>
						<p id="subject"><?= $teacher_extra_data_list["subject"] ?></p>

						<!--<label for="address">Адрес</label>
   <p id="address">г. Москва, ул. Ленина, д. 10</p>

   <label for="contact">Контактный номер</label>
   <p id="contact">+7 999 123 45 67</p>

   <label for="email">Электронная почта</label>
   <p id="email">example@example.com</p>

   <label for="school-name">Название школы</label>
   <p id="school-name">Средняя школа №1</p>-->

						<label for="password">Құпия сөз</label>
						<p id="password"><?= $teacher_extra_data_list["password"] ?></p>

						<!--<label for="bio">О себе</label>
   <textarea id="bio" placeholder="Напишите о себе"></textarea>
  </div>

  <div class="profile-button">
   <button type="submit">Сохранить изменения</button>-->
					</div>
				</div>
			</div>
		</div>
		<div id="modal8" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(8)">x</p>
				</div>
				<div class="add-new-uc-cel">
					<textarea id="newTextarea" placeholder="Оқу мақсатының тақырыбы ..." maxlength="500"></textarea>
					<label id="newTextareaLabel">500</label>
				</div>
				<div class="buttons-field">
					<button onclick="addNewUcCel(this)">Енгізу</button>
				</div>
			</div>
		</div>
		<div id="modal9" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(9)">x</p>
				</div>
				<div class="edit_uc_cels_table my_uc_cels" style="display: block;">
					<div class="edit_uc_cels_table_header">
						<label>Тақырып</label>
						<label>Балл</label>
					</div>
					<?php foreach ($userUcCels as $ucccel): ?>
					<div class="edit_uc_cels_table_body"
						 onclick="openModal2(<?= $ucccel["id"] ?>, event); creatorBtns()">
						<label><?= "<label>".$ucccel["code"]."</label> ".$ucccel["title"] ?></label>
						<label><?= $ucccel["max_bal"] ?></label>
					</div>
					<?php endforeach;?>
				</div>
				<div class="buttons-field">
					<button onclick="openModal(8)">Оқу мақсатын қосу</button>
				</div>
			</div>
		</div>

		<div id="modal10" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(10)">x</p>
				</div>
				<div class="change-ald-uc-cel">
					<textarea id="oldUcCelTextarea" maxlength="500"></textarea>
					<label id="oldUcCelTextareaLabel">500</label>
				</div>
				<div class="buttons-field">
					<button onclick="updateUcCel(this)">Өзгерту</button>
				</div>
			</div>
		</div>

		<div id="modal11" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(11)">x</p>
				</div>
				<table border="1" class="my_rooms my_room insert">
					<tr>
						<th>Сынып</th><td>
						<select id="room-clas">
							<option>Сынып</option>
							<option value="1">1</option>
							<option value="2">2</option>
							<option value="3">3</option>
							<option value="4">4</option>
							<option value="5">5</option>
							<option value="6">6</option>
							<option value="7">7</option>
							<option value="8">8</option>
							<option value="9">9</option>
							<option value="10">10</option>
							<option value="11">11</option>
							<option value="12">12</option>
						</select>
						</td>
					</tr>
					<tr>
						<th>Тақырып</th><td>
						<textarea id="room-title" maxlength="100" placeholder="Тақырып ..."></textarea>
						</td>
					</tr>
					<tr>
						<th>Басталуы</th><td>
						<input id="room-from-date" type="date">
						</td>
					</tr>
					<tr>
						<th>Аяқталуы</th><td>
						<input id="room-till-date" type="date">
						</td>
					</tr>
					<tr>
						<th>Уақыты</th><td>
						<input id="room-time" type="number" placeholder="Уақыт (mминут)">
						</td>
					</tr>
					<tr><th>Құпия сөз</th><td>
						<input type="password" id="room-password" maxlength="8" placeholder="Құпия сөз">
						</td></tr>
					<tr>
						<th>Оқу мақсаттары</th>
						<td>
							<button onclick="downloadUcCels(this)">Таңдау</button>
						</td>
					</tr>
				</table>
				<button onclick="addNewRoom(this)">Енгізу</button>
			</div>
		</div>

		<div id="modal12" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(12)">x</p>
				</div>
				<div class="edit_uc_cels_table my_uc_cels" style="display: block;">
					<div class="edit_uc_cels_table_header">
						<label>Тақырып</label>
						<label>Балл</label>
					</div>
					<div id="choose-room-uc-cels"></div>		
				</div>
			</div>
		</div>

		<div id="modal13" class="modal">
			<div class="modal-content">
				<div class="close-modal-div">
					<p class="close-modal-btn" onclick="closeModal(13)">x</p>
				</div>
				<div class="table_overlay">
					<table border="1" id="passed-students">
						<tr>
							<th>
								<select onchange="reloadPassedStudents(this)">
									<option value="">Литер</option>
									<option value="А">А</option>
									<option value="Ә">Ә</option>
									<option value="Б">Б</option>
									<option value="В">В</option>
									<option value="Г">Г</option>
									<option value="Д">Д</option>
								</select>
							</th>
							<th>ФИО</th>
							<th>Жиналған балл</th>
							<th>Күні</th>
						</tr>
					</table>
				</div>
				<button onclick="analyseResluts(this)">Анализ жасау</button>
			</div>
		</div>

		<div id="modal_21" class="modal2">
			<div class="modal2-overlay">
				<div id="modal-content2">
					<div id="modal-content2-inside">
						<button onclick="editUcCel()">Өзгерту</button>
						<button id="view-tasks-btn" onclick="viewTasks(this)">Тапсырмарды көру</button>
						<button id="ucCelDeleteBtn" onclick="removeUcCel()">Шығару</button>
						<div id="creator-btns">
							<button onclick="addTaskToUcCel()">Тапсырма енгізу</button>
							<button id="ucCelRemoveBtn" onclick="deleteUcCel()">Жою</button>
						</div>
						<button onclick="closeModal2()" style="background: linear-gradient(135deg, #ea7566ff 0%, #a26b4bff 100%);
															   ">Бас тарту</button>
					</div>
				</div>
			</div>
		</div>

		<div id="modal_22" class="modal2">
			<div class="modal2-overlay">
				<div id="modal-content2">
					<div id="modal-content2-inside">
						<button onclick="editUcCel()">Өзгерту</button>
						<button id="view-tasks-btn" onclick="viewTasks(this)">Тапсырмарды көру</button>
						<button id="ucCelDeleteBtn" onclick="removeUcCel()">Шығару</button>
						<div id="creator-btns">
							<button onclick="addTaskToUcCel()">Тапсырма енгізу</button>
							<button id="ucCelRemoveBtn" onclick="deleteUcCel()">Жою</button>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div id="modal3_1" class="modal2">
			<div class="modal2-overlay">
				<div id="modal-content2">
					<div id="modal-content2-inside">
						<form method="POST" action="/pages/pass_t_test.php">
							<input type="number" name="room-id" placeholder="Room ID" required>
							<button type="submit">Тестті бастау</button>
						</form>

					</div>
				</div>
			</div>
		</div>

		<div class="messagesWindowWrapper">
			<div class="messagesWindowContainer">

			</div>
		</div>

		<script>
			<?php require_once("./scripts/teacher.js"); ?>
		</script>
	</body>
</html>
