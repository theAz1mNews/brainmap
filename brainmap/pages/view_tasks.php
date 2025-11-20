<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION["teacher_data"]["view_tasks"])) {
	header('Location: /');
	exit();
}

require_once("./phps/db.php");

$uc_cel_id = $_SESSION["teacher_data"]["view_tasks"];

if (!isset($_SESSION["teacher_data"]["view_cel_data"])) {
	$uc_cel_sql = "SELECT * FROM uc_cels WHERE id = $uc_cel_id";

	$uc_cel_result = $conn->query($uc_cel_sql);
	$uc_cel_datas = $uc_cel_result->fetch_assoc();

	$_SESSION["teacher_data"]["view_cel_data"] = $uc_cel_datas;
} else {
	$uc_cel_datas = $_SESSION["teacher_data"]["view_cel_data"];
}

function fetchQuestions($conn, $uc_cel_id, $table) {
	$sql = "SELECT * FROM $table WHERE uc_cel_id = $uc_cel_id";
	$result = $conn->query($sql);
	return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

$tests_questions = fetchQuestions($conn, $uc_cel_id, "tests");
$multis_questions = fetchQuestions($conn, $uc_cel_id, "multi");
$pluss_questions = fetchQuestions($conn, $uc_cel_id, "plus");
$probs_questions = fetchQuestions($conn, $uc_cel_id, "missing_words_questions");

$question_length = 0;

$conn->close();

$room = [];

$tests_length = 0;
$multis_length = 0;

?>
<!--<<textarea style="width: 100%;height:100vh;">-->
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>GetLearn</title>
		<style>
			:root {
				color-scheme: light dark;
				--surface-primary: #ffffff;
				--surface-secondary: #f8fafc;
				--text-primary: #1e293b;
				--text-secondary: #64748b;
				--accent-primary: #2563eb;
				--accent-secondary: #1d4ed8;
				--danger: #dc2626;
				--border: #e2e8f0;
				--shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.05);
				--shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
				--shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
				--overlay: rgba(0, 0, 0, 0.5);
			}

			@media (prefers-color-scheme: dark) {
				:root {
					--surface-primary: #1e1e1e;
					--surface-secondary: #2d2d2d;
					--text-primary: #e5e7eb;
					--text-secondary: #9ca3af;
					--accent-primary: #3b82f6;
					--accent-secondary: #60a5fa;
					--border: #374151;
					--shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.3);
					--shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
					--shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.3);
					--overlay: rgba(0, 0, 0, 0.7);
				}
			}

			* {
				box-sizing: border-box;
				margin: 0;
				padding: 0;
				transition: background-color 0.3s ease, color 0.3s ease;
			}

			form {
				max-width: 1200px;
				margin: 2rem auto;
				padding: 0 1rem;
			}

			.uc_cel {
				background: var(--surface-primary);
				border-radius: 1rem;
				padding: 2rem;
				margin: 2rem 0;
				box-shadow: var(--shadow-md);
			}

			.uc_cel h2 {
				color: var(--text-primary);
				margin-bottom: 1.5rem;
				font-size: 1.25rem;
			}

			.test_questions_field,
			.multi_questions_field,
			.plus_questions_field,
			.prob_questions_field {
				background: var(--surface-secondary);
				padding: 1.5rem;
				border-radius: 0.75rem;
				margin: 1rem 0;
				overflow-x: auto;
			}

			.test_questions_field p,
			.multi_questions_field p,
			.prob_questions_field p {
				color: var(--text-primary);
				font-size: 1.1rem;
				margin-bottom: 1rem;
			}

			label {
				display: flex;
				align-items: center;
				gap: 0.5rem;
				padding: 0.75rem;
				margin: 0.5rem 0;
				border-radius: 0.5rem;
				cursor: pointer;
				transition: background-color 0.2s ease;
			}

			label:hover {
				background: var(--surface-primary);
			}

			input[type="radio"],
			input[type="checkbox"] {
				width: 1.25rem;
				height: 1.25rem;
				border: 2px solid var(--border);
				border-radius: 50%;
				appearance: none;
				transition: all 0.2s ease;
				cursor: pointer;
				position: relative;
			}

			input[type="checkbox"] {
				border-radius: 0.25rem;
			}

			input[type="radio"]:checked,
			input[type="checkbox"]:checked {
				background: var(--accent-primary);
				border-color: var(--accent-primary);
			}

			input[type="radio"]:checked::after,
			input[type="checkbox"]:checked::after {
				content: "";
				position: absolute;
				top: 50%;
				left: 50%;
				transform: translate(-50%, -50%);
				width: 0.5rem;
				height: 0.5rem;
				background: white;
				border-radius: 50%;
			}

			input[type="checkbox"]:checked::after {
				width: 0.75rem;
				height: 0.75rem;
				background: transparent;
				border: 2px solid white;
				border-top: 0;
				border-right: 0;
				transform: translate(-50%, -70%) rotate(-45deg);
			}

			table {
				min-width: 100vw;
				border-collapse: separate;
				border-spacing: 0;
				margin: 1rem 0;
			}

			th,
			td {
				padding: 1rem;
				text-align: left;
				border-bottom: 1px solid var(--border);
			}

			th {
				background: var(--surface-secondary);
				font-weight: 600;
				color: var(--text-primary);
			}

			select {
				padding: 0.5rem;
				border: 2px solid var(--border);
				border-radius: 0.5rem;
				background: var(--surface-secondary);
				color: var(--text-primary);
				font-size: 1rem;
				cursor: pointer;
				transition: all 0.2s ease;
			}

			select:focus {
				outline: none;
				border-color: var(--accent-primary);
				box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
			}

			button {
				background: var(--accent-primary);
				color: white;
				border-radius: 0.25rem;
				border: none;
				padding: 5px 7px;
				cursor: pointer;
				transition: all 0.3s ease;
				display: block;
			}

			.buttonn {
				border-radius: 0.75rem;
				font-size: 1.1rem;
				font-weight: 500;
				padding: 1rem 2rem;
				margin: 2rem auto;
				min-width: 200px;
			}

			button:hover {
				background: var(--accent-secondary);
				transform: translateY(-2px);
				box-shadow: var(--shadow-md);
			}

			@media (max-width: 768px) {
				.room_time_settings {
					margin: 1rem;
					padding: 1.5rem;
				}

				.room_time_settings h1 {
					font-size: 1.25rem;
				}

				#timer {
					font-size: 1.25rem;
					padding: 0.5rem 1rem;
				}

				.uc_cel {
					padding: 1.5rem;
					margin: 1.5rem 0;
				}

				.test_questions_field,
				.multi_questions_field,
				.plus_questions_field,
				.prob_questions_field {
					padding: 1rem;
				}

				label {
					padding: 0.5rem;
				}
			}

			@media (max-width: 480px) {
				.room_time_settings h1 {
					font-size: 1rem;
				}

				#timer {
					font-size: 1rem;
					padding: 0.5rem 0.75rem;
				}

				button {
					width: 100%;
				}
			}

			@media (prefers-reduced-motion: reduce) {
				* {
					animation-duration: 0.01ms !important;
					animation-iteration-count: 1 !important;
					transition-duration: 0.01ms !important;
					scroll-behavior: auto !important;
				}
			}
			.switch {
				position: relative;
				display: inline-block;
				width: 40px;
				height: 7px;
			}

			.switch input[type="checkbox"] { 
				opacity: 0;
				width: 0;
				height: 0;
			}

			.slider {
				position: absolute;
				cursor: pointer;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				background-color: #ccc;
				-webkit-transition: .4s;
				transition: .4s;
			}

			.slider:before {
				position: absolute;
				content: "";
				height: 16px;
				width: 16px;
				left: 4px;
				bottom: 4px;
				background-color: white;
				-webkit-transition: .4s;
				transition: .4s;
			}

			input[type="checkbox"]:checked + .slider {
				background-color: #2196F3;
			}

			input[type="checkbox"]:focus + .slider {
				box-shadow: 0 0 1px #2196F3;
			}

			input[type="checkbox"]:checked + .slider:before {
				-webkit-transform: translateX(16px);
				-ms-transform: translateX(16px);
				transform: translateX(16px);
			}

			.slider.round {
				border-radius: 10px;
			}

			.slider.round:before {
				border-radius: 50%;
			}
			textarea {
				width: 100%;
				border-radius: .5rem;
				padding: .5rem;
				margin: .5rem;
				resize: vertical;
			}
			.test_answers {
				position: relative;
			}
			.test_answers input[type="radio"] {
				z-index: 200;
				position: absolute;
				top: 0;
				left: 0;
			}
			.test_answers textarea {
				position: absolute;
				border-radius: .5rem 0 0 0;
			}
			.loader_wrapper {
				display: flex;
				justify-content: center;
			}
			.loader {
				width: 1rem;
				height: 1rem;
				border-radius: 50%;
				border: 4px solid gray;
				border-top: 4px solid white;
				animation: loaderView 1s ease-in-out infinite;
			}

			.table_cont {
				width: 100%;
				overflow-x: auto;
			}

			@keyframes loaderView {
				0% {
					transform: rotate(0deg);
				}
				50% {
					transform: rotate(180deg);
				}
				100% {
					transform: rotate(360deg);
				}
			}
			.message-container {
				position: fixed;
				top: 10px;
				right: 10px;
				display: flex;
				flex-direction: column;
				gap: 1rem;
				max-width: 300px;
				padding: 1rem;
				border-radius: 8px;
				z-index: 9999;
				opacity: 1;
			}

			.message-item {
				padding: 1rem;
				background-color: #fff;
				border-radius: 8px;
				box-shadow: 0 1px 4px rgba(0, 0, 0, 0.1);
				color: #333;
				font-size: 1rem;
				line-height: 1.5;
				max-width: 100%;
				opacity: 0;
				transform: translateX(100%);
				transition: opacity 0.5s ease, transform 0.5s ease;
				font-size: 1.1rem;
			}

			.message-item.show {
				opacity: 1;
				transform: translateX(0);
			}

			.message-item.hide {
				opacity: 0;
				transform: translateX(100%);
			}

			input[type="text"] {
				width: 100%;
				padding: .5rem;
				margin: .5rem;
				border-radius: .5rem;
			}

			.select_mode.hidden {
				display: none;
			}
			
			.inputs_buttons {
				position: relative;
			}
			.inputs_buttons input {
				padding-right: 2rem;
			}
			.inputs_buttons button {
				position: absolute;
				top: calc(50% - .8rem);
				right: -3px;
				width: 1.5rem;
				height: 1.5rem;
				z-index: 200;
			}

		</style>
	</head>
	<body>
		<div class="uc_cel">
			<h2><?= htmlspecialchars($uc_cel_datas["code"]." ".$uc_cel_datas['title']) ?></h2>

			<?php foreach ($tests_questions as $index => $test) : ?>
			<?php $tests_length++; $question_length++; ?>
			<div class="test_questions_field <?= $index?>">
				<label>
					<label class="switch">
						<input type="checkbox" onchange="hiddenQuestion(<?= $question_length ?>, this)">
						<span class="slider round"></span>
					</label>
					Өңдеу
				</label>
				<section id="question_section<?= $question_length ?>">
					<p disabled><textarea disabled><?= htmlspecialchars($test['question']) ?></textarea></p>
					<?php for ($i = 1; $i <= 4; $i++) : ?>
					<label classs="test_answers">
						<input disabled type="radio" <?php if ($test["answer"]==$i) {echo "checked";}?> name="test_<?= $uc_cel_datas["id"] ?>_<?= $tests_length ?>" value="<?= $i ?>">
						<textarea disabled><?= htmlspecialchars($test["answer$i"]) ?></textarea>
					</label>
					<?php endfor; ?>
					<button disabled onclick="editTest(<?= $test['id'] ?>,<?= $question_length ?>, this)">Жаңарту</button>
				</section>
			</div>
			<?php endforeach; ?>

			<?php foreach ($multis_questions as $index => $multi) : ?>
			<?php $multis_length++; $question_length++; ?>
			<div class="multi_questions_field">
				<label>
					<label class="switch">
						<input type="checkbox" onchange="hiddenQuestion(<?= $question_length ?>, this)">
						<span class="slider round"></span>
					</label>
					Өңдеу
				</label>
				<section id="question_section<?= $question_length ?>">
					<p><input disabled type="text" class="multi_<?= $index ?>" value="<?= htmlspecialchars($multi['question']) ?>"></p>
					<?php for ($i = 1; $i <= 6; $i++) : ?>
					<label>
						<input disabled type="checkbox" <?php
							   if (str_contains(strval($multi["answers"]), strval($i))) {
								   echo "checked";
							   }
							   ?>  class="multi_<?= $index ?>" value="<?= $i ?>">
						<input type="text" class="multi_<?= $index ?>_ch" value="<?= htmlspecialchars($multi["answer$i"]) ?>">
					</label>
					<?php endfor; ?>
					<button disabled onclick="editMulti(<?= $multi['id'] ?>,<?= $question_length ?>, this)">Жаңарту</button>
				</section>
			</div>
			<?php endforeach; ?>
			<?php $multis_length = 0; ?>

			<?php foreach ($pluss_questions as $pluss) : ?>
			<div class="plus_questions_field">
				<?php $question_length++ ?>
				<label>
					<label class="switch">
						<input type="checkbox" onchange="hiddenQuestion(<?= $question_length ?>, this)">
						<span class="slider round"></span>
					</label>
					Өңдеу
				</label>
				<section id="question_section<?= $question_length ?>">
					<div class="table_cont">
						<input disabled type="text" value="<?= $pluss['text'] ?>">
						<table>
							<tr>
								<th colspan="2">Сұрақтар</th>
								<th colspan="2">Жауаптар</th>
							</tr>
							<tr>
								<td colspan="2">1) <input disabled type="text" value="<?= $pluss['question1'] ?>"></td>
								<td colspan="2">A) <input disabled type="text" value="<?= $pluss["answer1"] ?>"></td>
							</tr>
							<tr>
								<td colspan="2">2) <input disabled type="text" value="<?= $pluss['question2'] ?>"></td>
								<td colspan="2">B) <input disabled type="text" value="<?= $pluss["answer2"] ?>"></td>
							</tr>
							<tr>
								<td colspan="2">3) <input disabled type="text" value="<?= $pluss['question3'] ?>"></td>
								<td colspan="2">C) <input disabled type="text" value="<?= $pluss["answer3"] ?>"></td>
							</tr>
							<tr>
								<td colspan="2">4) <input disabled type="text" value="<?= $pluss['question4'] ?>"></td>
								<td colspan="2">D) <input disabled type="text" value="<?= $pluss["answer4"] ?>"></td>
							</tr>
						</table>
					</div>
					<button onclick="editPlus(<?= $pluss['id'] ?>,<?= $question_length ?>, this)">Жаңарту</button>
				</section>
			</div>
			<?php endforeach; ?>

			<?php foreach ($probs_questions as $prob) : ?>
			<?php $question_length++; ?>
			<div class="prob_questions_field">
				<label>
					<label class="switch">
						<input type="checkbox" onchange="hiddenQuestion(<?= $question_length ?>, this)">
						<span class="slider round"></span>
					</label>
					Өңдеу
				</label>
				<section id="question_section<?= $question_length ?>">
					<?php $data = json_decode($prob['data'], true); ?>
					<p><textarea disabled id="prob_question"><?= $data['question'] ?></textarea></p>
					<div style="display: flex;">
						<label>
							<input type="radio" onchange="changeProbType(false, <?= $question_length ?>)" value="0" name='prob_type_<?= $question_length ?>' <?php echo $prob['type'] == 0 ? 'checked' : '' ?>>Қолдан енгізу
						</label>
						<label>
							<input type="radio" onchange="changeProbType(true, <?= $question_length ?>)" value="1" name='prob_type_<?= $question_length ?>' <?php echo $prob['type'] == 1 ? 'checked' : '' ?>>Вариант таңдау
						</label>
					</div>
					<?php if ($prob['type'] == 0) : ?>
					<div class="inputs_answers s<?= $question_length ?>">
						<p>Жауаптар</p>
						<button onclick="addInput(<?= $question_length ?>)" style="background: green;">Қосу</button>
						<?php foreach ($data['word'] as $index => $word) : ?>
						<div class="inputs_buttons"><input disabled type="text" class="prob_answer" placeholder="Prob question asnwer <?= $index+1 ?>" value="<?= $word ?>"><button onclick="removeInput(this)">x</button></div>
						<?php endforeach; ?>
					</div>
					<div class="select_mode s<?= $question_length ?> hidden">
						<p>Шатастыру жауаптары</p>
						<button onclick="addSelectInput(<?= $question_length ?>)" style="background: green;">Қосу</button>
						<div class="inputs_buttons"><input type="text" class="prob_extra" placeholder="Жауап"><button onclick="removeInput(<?= $index ?>,<?= $question_length ?>)">x</button></div>
					</div>

					<?php elseif ($prob['type'] == 1): ?>
					<div class="inputs_answers s<?= $question_length ?>">
						<p>Жауаптар</p>
						<button onclick="addInput(<?= $question_length ?>)" style="background: green;">Қосу</button>
						<?php foreach ($data['word'] as $index => $val) : ?>
						<div class="inputs_buttons"><input disabled type="text" class="prob_answer" placeholder="Жауап" value="<?= $val ?>"><button onclick="removeInput(this)">x</button></div>
						<?php endforeach; ?>
					</div>

					<div class="select_mode s<?= $question_length ?>">
						<p>Шатастыру жауаптары</p>
						<button onclick="addSelectInput(<?= $question_length ?>)" style="background: green;">Қосу</button>
						<?php foreach ($data['extra-word'] as $index => $val) : ?>
						<div class="inputs_buttons"><input disabled type="text" class="prob_extra" placeholder="Жауап" value="<?= $val ?>"><button onclick="removeInput(this)">x</button></div>
						<?php endforeach; ?>
					</div>
					<?php endif; ?>
					<button disabled onclick="editProb(<?= $prob['id'] ?>,<?= $question_length ?>, this)" style="margin-top: 1rem;">Жаңарту</button>
				</section>
			</div>
			<?php endforeach; ?>

			<button class="buttonn" onclick="window.location='/phps/left_view.php'">Аяқтау</button>
		</div>

		<div class="message-container"></div>

		<script>
			<?php require_once("./scripts/tasks.js"); ?>
		</script>
	</body>
</html>
<!--</textarea>-->