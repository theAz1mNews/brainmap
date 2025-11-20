<?php
session_start();

if (!isset($_SESSION["director_data"])) {
	echo "Сен өте ақылдысың ба?";
	header("Location: /");
	exit();
}

require_once("./phps/db.php");

$url_server_path = "https://brainmap.azimus.netcraze.link";
$url_server_path = "https://926a9e8c-97ce-4695-9930-9b80ea0017be-00-27036d6db5qo4.pike.replit.dev";

// Fetch director information
$sql = "SELECT * FROM directors WHERE iin = '".$_SESSION["director_data"]["iin"]."'";
$res = $conn->query($sql)->fetch_assoc();

$_SESSION["director_data"]["school"] = $res["school"];
$_SESSION["director_data"]["fio"] = $res["fio"];

// Fetch school information
$sql = "SELECT * FROM school WHERE id = ".$res["school"];
$res2 = $conn->query($sql)->fetch_assoc();

// Handle filters
$filter_teacher = $_GET['teacher'] ?? '';
$filter_subject = $_GET['subject'] ?? '';
$filter_class = $_GET['class'] ?? '';
$filter_chorak = $_GET['chorak'] ?? '';

$conditions = [];
if ($filter_teacher) $conditions[] = "dd.teacher_fio = '$filter_teacher'";
if ($filter_subject) $conditions[] = "dd.subject = '$filter_subject'";
if ($filter_class) $conditions[] = "dd.class = '$filter_class'";
if ($filter_chorak) $conditions[] = "dd.chorak = '$filter_chorak'";

$condition_sql = count($conditions) > 0 ? "AND " . implode(" AND ", $conditions) : "";

// Fetch director_datas with teacher fio and conditions
$sql = "
    SELECT dd.*, t.fio AS teacher_fio 
    FROM director_datas dd 
    LEFT JOIN teachers t ON dd.t_id = t.id 
    WHERE dd.school = ".$res["school"]." $condition_sql";
$res3 = $conn->query($sql);

// Fetch distinct values from director_datas for filters
$teachers = $conn->query("SELECT DISTINCT t.fio FROM director_datas dd LEFT JOIN teachers t ON dd.t_id = t.id WHERE dd.school = ".$res["school"]);
$subjects = $conn->query("SELECT DISTINCT subject FROM director_datas WHERE school = ".$res["school"]);
$classes = $conn->query("SELECT DISTINCT class FROM director_datas WHERE school = ".$res["school"]);
$quarters = $conn->query("SELECT DISTINCT chorak FROM director_datas WHERE school = ".$res["school"]);
$t_rooms = $conn->query("SELECT * FROM t_test_rooms WHERE school = ".$res["school"]);

$conn->close();
?>

<!DOCTYPE html>
<html lang="kk">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>BrainMap - Директор бақылау тақтасы</title>
		<style>
			<?php require_once("./elements/logo/logo.css"); ?>
			<?php require_once("./styles/director.css"); ?>

			.headerrr-logo svg path {
				stroke: #44f;
				stroke-width: 19;
			}
		</style>
	</head>
	<body>
		<div class="app-container">
			<header class="header">
				<div class="header-content">
					<?php require_once("./elements/logo/logo.html"); ?>
					<button class="burger-menu" id="burger-menu">
						<span class="burger-line"></span>
						<span class="burger-line"></span>
						<span class="burger-line"></span>
					</button>
					<nav class="nav-container" id="nav-container">
						<ul class="navigation">
							<li class="nav-item active" data-section="knowledge">Білім сапасы</li>
							<li class="nav-item" data-section="tests">Тесттер бөлімі</li>
							<li class="nav-item" data-section="students">Оқушылар</li>
							<li class="nav-item" data-section="teachers">Мұғалімдер</li>
							<li class="nav-item" data-section="upload">Файл жүктеу</li>
							<li class="nav-item" data-section="profile">Профиль</li>
							<li class="nav-item" data-section="log-out">Шығу</li>
						</ul>
					</nav>
				</div>
			</header>

			<main class="main-content">
				<!-- Knowledge Quality Section -->
				<section id="section-knowledge" class="page-section active">
					<h2 class="section-title">Білім сапасы деректері</h2>

					<form method="GET" class="filter-form">
						<div class="form-group">
							<label class="form-label">Мұғалім:</label>
							<select name="teacher" class="form-select">
								<option value="">Барлығы</option>
								<?php while ($teacher = $teachers->fetch_assoc()): ?>
								<option value="<?= htmlspecialchars($teacher['fio']) ?>" <?= $teacher['fio'] == $filter_teacher ? 'selected' : '' ?>>
									<?= htmlspecialchars($teacher['fio']) ?>
								</option>
								<?php endwhile; ?>
							</select>
						</div>

						<div class="form-group">
							<label class="form-label">Пән:</label>
							<select name="subject" class="form-select">
								<option value="">Барлығы</option>
								<?php while ($subject = $subjects->fetch_assoc()): ?>
								<option value="<?= htmlspecialchars($subject['subject']) ?>" <?= $subject['subject'] == $filter_subject ? 'selected' : '' ?>>
									<?= htmlspecialchars($subject['subject']) ?>
								</option>
								<?php endwhile; ?>
							</select>
						</div>

						<div class="form-group">
							<label class="form-label">Сынып:</label>
							<select name="class" class="form-select">
								<option value="">Барлығы</option>
								<?php while ($class = $classes->fetch_assoc()): ?>
								<option value="<?= htmlspecialchars($class['class']) ?>" <?= $class['class'] == $filter_class ? 'selected' : '' ?>>
									<?= htmlspecialchars($class['class']) ?>
								</option>
								<?php endwhile; ?>
							</select>
						</div>

						<div class="form-group">
							<label class="form-label">Тоқсан:</label>
							<select name="chorak" class="form-select">
								<option value="">Барлығы</option>
								<?php while ($quarter = $quarters->fetch_assoc()): ?>
								<option value="<?= htmlspecialchars($quarter['chorak']) ?>" <?= $quarter['chorak'] == $filter_chorak ? 'selected' : '' ?>>
									<?= htmlspecialchars($quarter['chorak']) ?>
								</option>
								<?php endwhile; ?>
							</select>
						</div>

						<div class="form-group">
							<button type="submit" class="btn btn-primary">Сүзу</button>
						</div>
					</form>

					<div class="table-container">
						<table id="data-table" class="data-table">
							<thead>
								<tr>
									<th>Мұғалімнің толық аты-жөні</th>
									<th>Пән</th>
									<th>Сынып</th>
									<th>Тоқсан</th>
									<th>Сабақ ұзақтығы</th>
									<th>Өткізілген сабақтар</th>
									<th>Қалған сабақтар</th>
									<th>Баға</th>
									<th>2 (нашар)</th>
									<th>3 (орташа)</th>
									<th>4 (жақсы)</th>
									<th>5 (өте жақсы)</th>
									<th>Білім сапасы</th>
									<th>Үлгерім</th>
									<th>Күні</th>
								</tr>
							</thead>
							<tbody>
								<?php if ($res3->num_rows > 0): ?>
								<?php while ($row = $res3->fetch_assoc()): ?>
								<tr>
									<td><?= htmlspecialchars($row['teacher_fio']) ?></td>
									<td><?= htmlspecialchars($row['subject']) ?></td>
									<td><?= htmlspecialchars($row['class']) ?></td>
									<td><?= htmlspecialchars($row['chorak']) ?></td>
									<td><?= htmlspecialchars($row['s_len']) ?></td>
									<td><?= htmlspecialchars($row['d_l']) ?></td>
									<td><?= htmlspecialchars($row['dn_l']) ?></td>
									<td><?= htmlspecialchars($row['s_b']) ?></td>
									<td><?= htmlspecialchars($row['w_2']) ?></td>
									<td><?= htmlspecialchars($row['w_3']) ?></td>
									<td><?= htmlspecialchars($row['w_4']) ?></td>
									<td><?= htmlspecialchars($row['w_5']) ?></td>
									<td><?= htmlspecialchars($row['b_s']) ?>%</td>
									<td><?= htmlspecialchars($row['ul']) ?>%</td>
									<td><?= htmlspecialchars($row['datee']) ?></td>
								</tr>
								<?php endwhile; ?>
								<?php else: ?>
								<tr><td colspan="15">Деректер табылған жоқ.</td></tr>
								<?php endif; ?>
							</tbody>
						</table>
					</div>

					<div style="margin-top: 2rem;">
						<button class="btn btn-primary" onclick="exportToExcel()">Excel-ге экспорттау</button>
					</div>
				</section>

				<section id="section-tests" class="page-section">
					<h2>Тесттер бөлімі</h2>
					<table class="tTestRooms">
						<tr>
							<th>ID</th>
							<th>Тақырып</th>
							<th>Тапсырды</th>
							<th>Көру</th>
						</tr>
						<?php if ($t_rooms && $t_rooms->num_rows > 0): ?>
						<?php while ($room = $t_rooms->fetch_assoc()): ?>
						<tr>
							<td><?= htmlspecialchars($room['id']) ?></td>
							<td><?= htmlspecialchars($room['title']) ?></td>
							<td>
								<?php if ($room['passed'] > 0): ?>
								<button>
									<p> Көру (<?= $room['passed'] ?>)</p>
								</button>
								<?php else: ?>
								<p>0</p>
								<?php endif; ?>
							</td>
							<td>
								<button 
										data-id="<?= htmlspecialchars($room['id']) ?>" 
										data-title="<?= htmlspecialchars($room['title']) ?>" 
										onclick="viewTests(event)">
									<label>Көру</label>
								</button>
							</td>
						</tr>
						<?php endwhile; ?>
						<?php endif; ?>
					</table>

					<form id="addTTest">
						<input type="text" placeholder="Тақырып енгізіңіз" required>
						<button type="submit">Қосу</button>
					</form>
				</section>

				<section id="section-tests-view" class="page-section" style="display:none;">
					<h2 id="roomTitle">Бөлме</h2>
					<table class="tQuestions">
						<tr>
							<th>ID</th>
							<th>Сұрақ</th>
							<th>Жауаптар</th>
							<th>Дұрыс жауаптар</th>
						</tr>
					</table>

					<form id="addTQuestion">
						<h3>Жаңа сұрақ қосу</h3>
						<input type="hidden" name="room">
						<input type="text" name="question" placeholder="Сұрақ" required>

						<div class="answers">
							<label>1. <input type="text" name="answer1" placeholder="Жауап 1" required> <input type="checkbox" name="correct[]" value="1"> Дұрыс</label><br>
							<label>2. <input type="text" name="answer2" placeholder="Жауап 2" required> <input type="checkbox" name="correct[]" value="2"> Дұрыс</label><br>
							<label>3. <input type="text" name="answer3" placeholder="Жауап 3" required> <input type="checkbox" name="correct[]" value="3"> Дұрыс</label><br>
							<label>4. <input type="text" name="answer4" placeholder="Жауап 4" required> <input type="checkbox" name="correct[]" value="4"> Дұрыс</label><br>
							<label>5. <input type="text" name="answer5" placeholder="Жауап 5 (міндетті емес)"> <input type="checkbox" name="correct[]" value="5"> Дұрыс</label><br>
							<label>6. <input type="text" name="answer6" placeholder="Жауап 6 (міндетті емес)"> <input type="checkbox" name="correct[]" value="6"> Дұрыс</label><br>
						</div>

						<button type="submit">Қосу</button>
					</form>
				</section>



				<!-- Students Section -->
				<section id="section-students" class="page-section">
					<h2 class="section-title">Оқушылар</h2>

					<div class="filter-form">
						<div class="form-group">
							<label class="form-label" for="student-filter">Сүзу:</label>
							<select id="student-filter" class="form-select">
								<option value="fio">ФИО</option>
								<option value="iin">ИИН</option>
								<option value="datee">Туған күн</option>
								<option value="clas">Сынып</option>
							</select>
						</div>

						<div class="form-group">
							<label class="form-label" for="student-search">Іздеу:</label>
							<input type="text" id="student-search" class="form-input" placeholder="Іздеу мәтінін енгізіңіз">
						</div>

						<div class="form-group">
							<button id="student-fetch" class="btn btn-primary">Іздеу</button>
						</div>
					</div>

					<div class="table-container">
						<table class="data-table">
							<thead>
								<tr>
									<th>ФИО</th>
									<th>ИИН</th>
									<th>Сынып</th>
									<th>Құпия сөз</th>
								</tr>
							</thead>
							<tbody id="studentTable">
								<tr>
									<td colspan="4">Деректер қол жетімді емес</td>
								</tr>
							</tbody>
						</table>
					</div>
				</section>

				<!-- Teachers Section -->
				<section id="section-teachers" class="page-section">
					<h2 class="section-title">Мұғалімдер</h2>

					<div class="filter-form">
						<div class="form-group">
							<label class="form-label" for="teacher-filter">Сүзу:</label>
							<select id="teacher-filter" class="form-select">
								<option value="fio">ФИО</option>
								<option value="iin">ИИН</option>
								<option value="date">Туған күн</option>
								<option value="subject">Пән</option>
							</select>
						</div>

						<div class="form-group">
							<label class="form-label" for="teacher-search">Іздеу:</label>
							<input type="text" id="teacher-search" class="form-input" placeholder="Іздеу мәтінін енгізіңіз">
						</div>

						<div class="form-group">
							<button id="teacher-fetch" class="btn btn-primary">Іздеу</button>
						</div>
					</div>

					<div class="table-container">
						<table class="data-table">
							<thead>
								<tr>
									<th>ФИО</th>
									<th>ИИН</th>
									<th>Күні</th>
									<th>Пән</th>
									<th>Мектеп</th>
									<th>Құпия сөз</th>
								</tr>
							</thead>
							<tbody id="teacherTable">
								<tr>
									<td colspan="6">Деректер қол жетімді емес</td>
								</tr>
							</tbody>
						</table>
					</div>
				</section>

				<!-- Upload Section -->
				<section id="section-upload" class="page-section">
					<h2 class="section-title">Файлдарды жүктеу</h2>

					<div class="upload-grid">
						<div class="upload-card">
							<h3>Оқушылар файлын жүктеу</h3>
							<form id="studentFileForm">
								<div class="file-input">
									<input type="file" id="studentFileInput" required>
								</div>
								<button type="submit" class="btn btn-primary" id="studentFileUpload">Жүктеу</button>
							</form>
						</div>

						<div class="upload-card">
							<h3>Мұғалімдер файлын жүктеу</h3>
							<form id="teacherFileForm">
								<div class="file-input">
									<input type="file" id="teacherFileInput" required>
								</div>
								<button type="submit" class="btn btn-primary">Жүктеу</button>
							</form>
						</div>
					</div>
				</section>

				<!-- Profile Section -->
				<section id="section-profile" class="page-section">
					<h2 class="section-title">Профиль</h2>

					<div class="profile-grid">
						<div class="profile-card">
							<h3>Директор туралы ақпарат</h3>
							<div class="profile-item">
								<span class="profile-label">Толық аты-жөні</span>
								<span class="profile-value"><?= htmlspecialchars($res['fio']) ?></span>
							</div>
							<div class="profile-item">
								<span class="profile-label">ЖСН (ИИН)</span>
								<span class="profile-value"><?= htmlspecialchars($res['iin']) ?></span>
							</div>
							<div class="profile-item">
								<span class="profile-label">Мектеп</span>
								<span class="profile-value"><?= htmlspecialchars($res['school']) ?></span>
							</div>
							<div class="profile-item">
								<span class="profile-label">Құпиясөз</span>
								<span class="profile-value">••••••••</span>
							</div>
						</div>

						<div class="profile-card">
							<h3>Мектеп туралы ақпарат</h3>
							<div class="profile-item">
								<span class="profile-label">Облыс</span>
								<span class="profile-value"><?= htmlspecialchars($res2['oblast']) ?></span>
							</div>
							<div class="profile-item">
								<span class="profile-label">Аудан</span>
								<span class="profile-value"><?= htmlspecialchars($res2['rayon']) ?></span>
							</div>
							<div class="profile-item">
								<span class="profile-label">Мектеп атауы</span>
								<span class="profile-value"><?= htmlspecialchars($res2['name']) ?></span>
							</div>
						</div>
					</div>
				</section>
			</main>
		</div>

		<script>
			<?php require_once("./scripts/director.js"); ?>
		</script>
		<script src="https://cdn.sheetjs.com/xlsx-0.19.3/package/dist/xlsx.full.min.js"></script>
	</body>
</html>
