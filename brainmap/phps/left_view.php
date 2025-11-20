<?php
session_start();

unset($_SESSION["teacher_data"]["view_tasks"]);

header("Location: /");

?>