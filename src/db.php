<?php
// Database connection - settings come from the container environment
session_start();
mysqli_report(MYSQLI_REPORT_OFF);
$conn = null;
for ($i = 0; $i < 15 && !$conn; $i++) {
    $c = @new mysqli(getenv('DB_HOST') ?: 'db', getenv('DB_USER') ?: 'root',
                     getenv('DB_PASS') ?: 'root', getenv('DB_NAME') ?: 'taskpad');
    if (!$c->connect_errno) { $conn = $c; } else { sleep(1); }
}
if (!$conn) { http_response_code(500); die("Database connection failed"); }
$conn->set_charset('utf8mb4');

function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function header_html($title) {
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>' . e($title) . '</title>'
       . '<link rel="stylesheet" href="style.css"></head><body><div class="card">'
       . '<h1 id="app-name">TaskPad</h1>';
}
function footer_html() {
    echo '<p class="roll" id="roll-no">FA23-BDS-057 &middot; CSC418 DevOps Assignment 3</p></div></body></html>';
}
