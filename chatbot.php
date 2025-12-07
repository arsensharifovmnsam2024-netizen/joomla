<?php
header('Content-Type: application/json; charset=utf-8');

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if ($q === '') {
    echo json_encode(['results' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'joomla_db';
$tablePrefix = 'pab24_';

$mysqli = @new mysqli($dbHost, $dbUser, $dbPass, $dbName);
$mysqli->set_charset("utf8");

if ($mysqli->connect_errno) {
    echo json_encode(['results' => [], 'error' => 'DB connection failed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$sql = "SELECT id, title, introtext 
        FROM {$tablePrefix}content
        WHERE LOWER(title) LIKE ? OR LOWER(introtext) LIKE ?
        LIMIT 5";

$normalized = mb_strtolower($q, 'UTF-8');
$words = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);
$base = $words ? $words[0] : $normalized;
foreach ($words as $w) {
    if (mb_strlen($w, 'UTF-8') > mb_strlen($base, 'UTF-8')) {
        $base = $w;
    }
}
$base = preg_replace('/(ом|ем|ам|ям|ах|ях|ами|ями|у|ю|а|я|и|і|о|е|м)$/u', '', $base);
if (mb_strlen($base, 'UTF-8') < 3) {
    $base = $normalized;
}

$like = '%' . $base . '%';

$stmt = $mysqli->prepare($sql);
$stmt->bind_param('ss', $like, $like);
$stmt->execute();
$result = $stmt->get_result();

$items = [];

while ($row = $result->fetch_assoc()) {
    $snippet = strip_tags($row['introtext']);
    if (mb_strlen($snippet, 'UTF-8') > 150) {
        $snippet = mb_substr($snippet, 0, 150, 'UTF-8') . '...';
    }

    $items[] = [
        'title' => $row['title'],
        'snippet' => $snippet,
        'link' => '/joomla/index.php?option=com_content&view=article&id=' . $row['id']
    ];
}

echo json_encode(['results' => $items], JSON_UNESCAPED_UNICODE);

