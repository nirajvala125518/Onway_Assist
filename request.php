<?php require 'config.php'; need('user');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Use POST to create a repair request.'); }
$mechanicId = filter_var($_POST['mechanic_id'] ?? null, FILTER_VALIDATE_INT);
$issue = trim((string)($_POST['issue'] ?? ''));
$lat = filter_var($_COOKIE['lat'] ?? null, FILTER_VALIDATE_FLOAT);
$lng = filter_var($_COOKIE['lng'] ?? null, FILTER_VALIDATE_FLOAT);
if (!$mechanicId || $issue === '' || strlen($issue) > 255) { http_response_code(400); exit('Enter a valid mechanic and a problem description.'); }
if ($lat === false || $lng === false || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
  http_response_code(400); exit('Select your current location before requesting a mechanic.');
}
$nearby = near('mechanic', (float)$lat, (float)$lng);
$eligible = false;
foreach ($nearby as $provider) if ((int)$provider['id'] === $mechanicId) { $eligible = true; break; }
if (!$eligible) { http_response_code(404); exit('This mechanic is not an approved provider within 5 km of your selected location.'); }
q("INSERT INTO requests(user_id,mechanic_id,issue,lat,lng) VALUES(?,?,?,?,?)", 'iisdd',
  $_SESSION['uid'], $mechanicId, $issue, (float)$lat, (float)$lng);
notify_user($mechanicId, 'New repair request', 'A customer has submitted a repair request: ' . $issue, 'provider/dashboard.php');
echo 'ok';
