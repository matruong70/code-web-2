<?php
require 'config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); $_SESSION = []; session_destroy(); session_start(); flash('Bạn đã đăng xuất.'); }
go('index.php');
