<?php
require_once('./phps/db.php');
?>

<!DOCTYPE html>
<html lang="kk">
	<head>
		<meta charset="UTF-8">
		<title>Мектептер мен директорларды басқару</title>
		<style>
			body { font-family: Arial; background:#f5f5f5; margin:20px; }
			.container { display:grid; grid-template-columns:1fr 1fr; gap:30px; }
			.card { background:#fff; padding:20px; border-radius:10px; box-shadow:0 0 10px rgba(0,0,0,0.1); }
			input, select, button { margin:5px 0; padding:6px; width:100%; border-radius:5px; border:1px solid #ccc; }
			button { cursor:pointer; background:#1976d2; color:#fff; font-weight:bold; }
			.msg { margin-top:10px; font-weight:bold; }
			.msg.success { color:green; }
			.msg.error { color:red; }
			.hidden { display:none; }
		</style>
	</head>
	<body>
		<h2>Мектептер мен директорларды басқару панелі</h2>

		<div class="container">

			<!-- ==================== МЕКТЕП ҚОСУ ==================== -->
			<div class="card">
				<h3>Мектеп қосу</h3>
				<form id="schoolForm">
					<label>Облыс:</label>
					<select id="school_oblast"></select>

					<label>Аудан:</label>
					<select id="school_rayon"></select>

					<label>Мектеп атауы:</label>
					<input type="text" id="school_name" placeholder="Мектеп атауы">

					<button type="button" onclick="addSchool()">Қосу</button>
					<div id="school_msg" class="msg"></div>
				</form>

				<hr>

				<h4>Мектепті өзгерту немесе жою</h4>
				<label>Облыс:</label>
				<select id="search_oblast"></select>

				<label>Аудан:</label>
				<select id="search_rayon"></select>

				<label>Мектеп:</label>
				<select id="search_school"></select>

				<button onclick="loadSchoolToEdit()">Өңдеу</button>
				<button onclick="deleteSchool()">Жою</button>

				<form id="editSchoolForm" class="hidden">
					<input type="hidden" id="edit_school_id">
					<label>Мектеп атауы:</label>
					<input type="text" id="edit_school_name">
					<button type="button" onclick="updateSchool()">Сақтау</button>
				</form>

			</div>


			<!-- ==================== ДИРЕКТОР ҚОСУ ==================== -->
			<div class="card">
				<h3>Директор қосу</h3>
				<form id="directorForm">
					<label>Т.А.Ә:</label>
					<input type="text" id="director_fio" placeholder="Толық аты-жөні">

					<label>ЖСН:</label>
					<input type="text" id="director_iin" placeholder="ЖСН">

					<label>Облыс:</label>
					<select id="dir_oblast"></select>

					<label>Аудан:</label>
					<select id="dir_rayon"></select>

					<label>Мектеп:</label>
					<select id="dir_school"></select>

					<button type="button" onclick="addDirector()">Қосу</button>
					<div id="director_msg" class="msg"></div>
				</form>

				<hr>

				<h4>Директорды өзгерту немесе жою</h4>
				<label>Облыс:</label>
				<select id="edit_dir_oblast"></select>

				<label>Аудан:</label>
				<select id="edit_dir_rayon"></select>

				<label>Мектеп:</label>
				<select id="edit_dir_school"></select>

				<button onclick="loadDirectorToEdit()">Директорды жүктеу</button>
				<button onclick="deleteDirector()">Жою</button>

				<form id="editDirectorForm" class="hidden">
					<input type="hidden" id="edit_director_id">
					<label>Т.А.Ә:</label>
					<input type="text" id="edit_director_fio">

					<label>ЖСН:</label>
					<input type="text" id="edit_director_iin">

					<button type="button" onclick="updateDirector()">Сақтау</button>
				</form>
			</div>

		</div>

		<script>
			async function fetchJSON(url, data) {
				const res = await fetch(url, {
					method: "POST",
					headers: {"Content-Type":"application/json"},
					body: JSON.stringify(data)
				});
				return await res.json();
			}

			// ---------- Load initial oblasts ----------
			document.addEventListener("DOMContentLoaded", async()=>{
				const res = await fetchJSON("phps/admin_api.php", {action:"get_oblasts"});
				['school_oblast','search_oblast','dir_oblast','edit_dir_oblast'].forEach(id=>{
					fillSelect(id, res, "Облысты таңдаңыз");
				});
			});

			function fillSelect(id, data, placeholder){
				const s = document.getElementById(id);
				s.innerHTML = `<option value="">${placeholder}</option>`;
				data.forEach(v=>{
					s.innerHTML += `<option value="${v}">${v}</option>`;
				});
			}

			// ---------- Linked selects ----------
			['school_oblast','search_oblast','dir_oblast','edit_dir_oblast'].forEach(id=>{
				document.getElementById(id).addEventListener('change', async e=>{
					const oblast = e.target.value;
					const res = await fetchJSON("phps/admin_api.php",{action:"get_rayons", oblast});
					let rayonSelectId = id.replace('oblast','rayon');
					fillSelect(rayonSelectId, res, "Ауданды таңдаңыз");
				});
			});

			['search_rayon','dir_rayon','edit_dir_rayon'].forEach(id=>{
				document.getElementById(id).addEventListener('change', async e=>{
					const rayon = e.target.value;
					const res = await fetchJSON("phps/admin_api.php",{action:"get_schools", rayon});
					let schoolSelectId = id.replace('rayon','school');
					fillSelect(schoolSelectId, res.map(s=>s.name), "Мектепті таңдаңыз");
					document.getElementById(schoolSelectId).dataset.ids = JSON.stringify(res);
				});
			});

			// ---------- School CRUD ----------
			async function addSchool(){
				const oblast=document.getElementById('school_oblast').value;
				const rayon=document.getElementById('school_rayon').value;
				const name=document.getElementById('school_name').value;
				const msg=document.getElementById('school_msg');
				const res=await fetchJSON("phps/admin_api.php",{action:"add_school", oblast, rayon, name});
				msg.textContent=res.message;
				msg.className="msg "+(res.status?"success":"error");
			}

			async function loadSchoolToEdit(){
				const sel=document.getElementById('search_school');
				if(!sel.value)return;
				const id=JSON.parse(sel.dataset.ids).find(s=>s.name===sel.value).id;
				document.getElementById('edit_school_id').value=id;
				document.getElementById('edit_school_name').value=sel.value;
				document.getElementById('editSchoolForm').classList.remove('hidden');
			}

			async function updateSchool(){
				const id=document.getElementById('edit_school_id').value;
				const name=document.getElementById('edit_school_name').value;
				const res=await fetchJSON("phps/admin_api.php",{action:"update_school", id, name});
				alert(res.message);
			}

			async function deleteSchool(){
				const sel=document.getElementById('search_school');
				if(!sel.value)return;
				const id=JSON.parse(sel.dataset.ids).find(s=>s.name===sel.value).id;
				if(confirm("Мектепті жоюға сенімдісіз бе?")){
					const res=await fetchJSON("phps/admin_api.php",{action:"delete_school", id});
					alert(res.message);
				}
			}

			// ---------- Director CRUD ----------
			async function addDirector(){
				const fio=document.getElementById('director_fio').value;
				const iin=document.getElementById('director_iin').value;
				const school=document.getElementById('dir_school').value;
				const msg=document.getElementById('director_msg');
				const ids=JSON.parse(document.getElementById('dir_school').dataset.ids || '[]');
				const school_id=ids.find(s=>s.name===school)?.id || null;
				const res=await fetchJSON("phps/admin_api.php",{action:"add_director", fio, iin, school_id});
				msg.textContent=res.message;
				msg.className="msg "+(res.status?"success":"error");
			}

			async function loadDirectorToEdit(){
				const sel=document.getElementById('edit_dir_school');
				if(!sel.value)return;
				const ids=JSON.parse(sel.dataset.ids||'[]');
				const school_id=ids.find(s=>s.name===sel.value)?.id;
				const res=await fetchJSON("phps/admin_api.php",{action:"get_director_by_school", school_id});
				if(res && res.id){
					document.getElementById('edit_director_id').value=res.id;
					document.getElementById('edit_director_fio').value=res.fio;
					document.getElementById('edit_director_iin').value=res.iin;
					document.getElementById('editDirectorForm').classList.remove('hidden');
				} else alert("Бұл мектептің директоры табылмады");
			}

			async function updateDirector(){
				const id=document.getElementById('edit_director_id').value;
				const fio=document.getElementById('edit_director_fio').value;
				const iin=document.getElementById('edit_director_iin').value;
				const res=await fetchJSON("phps/admin_api.php",{action:"update_director", id, fio, iin});
				alert(res.message);
			}

			async function deleteDirector(){
				const sel=document.getElementById('edit_dir_school');
				if(!sel.value)return;
				const ids=JSON.parse(sel.dataset.ids||'[]');
				const school_id=ids.find(s=>s.name===sel.value)?.id;
				if(confirm("Директорды жоюға сенімдісіз бе?")){
					const res=await fetchJSON("phps/admin_api.php",{action:"delete_director", school_id});
					alert(res.message);
				}
			}
		</script>
	</body>
</html>
