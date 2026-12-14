<?php
require 'db.php';
header('Content-Type: application/json');
echo json_encode(['status' => 'ok', 'db' => $conn->ping() ? 'up' : 'down', 'student' => 'FA23-BDS-057']);
