<?php
session_start();
$db = new mysqli('localhost', 'root', '', 'onway_assist');   // host, user, password, database
const BASE = '/onway-assist/';                                // folder name inside htdocs

function q($sql, $types = '', ...$p) {                        // prepared statement helper (prevents SQL injection)
    global $db; $s = $db->prepare($sql);
    if ($p) $s->bind_param($types, ...$p);
    $s->execute(); return $s;
}
function rows($s) { return $s->get_result()->fetch_all(MYSQLI_ASSOC); }
function h($s) { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }
function notify_user($userId, $title, $message, $link = null) {
    q("INSERT INTO notifications(user_id,title,message,link) VALUES(?,?,?,?)", 'isss', (int)$userId, $title, $message, $link);
}
function money($n) { return '₹' . number_format((float)$n, 2); }
function need(...$roles) {                                    // role-based access control
    if (!in_array($_SESSION['role'] ?? '', $roles)) { header('Location: ' . BASE . 'login.php'); exit; }
}
// Haversine formula: distance (km) between user and each approved provider, keep only <= 5 km
function near($role, $lat, $lng) {
    $sql = "SELECT id,name,phone,vehicle_type,rating,lat,lng,
            (6371*ACOS(LEAST(1,COS(RADIANS(?))*COS(RADIANS(lat))*COS(RADIANS(lng)-RADIANS(?))+SIN(RADIANS(?))*SIN(RADIANS(lat))))) AS dist
            FROM users WHERE role=? AND approved=1 HAVING dist<=5 ORDER BY dist";
    return rows(q($sql, 'ddds', $lat, $lng, $lat, $role));
}
