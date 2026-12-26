<?php
require dirname(__DIR__, 2).'/config/admin.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { $_SESSION = []; session_destroy(); }
go('admin/login.php');
