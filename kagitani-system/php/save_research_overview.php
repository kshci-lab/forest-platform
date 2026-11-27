<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/connect_db.php';

function overview_response($status, $body) {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') overview_response(405, ['success' => false, 'error' => 'POSTで送信してください。']);
if (empty($_SESSION['USERID']) || empty($_SESSION['MAPID'])) {
    overview_response(401, ['success' => false, 'error' => 'ログイン状態またはマップを確認できません。']);
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) overview_response(400, ['success' => false, 'error' => '入力内容を読み取れませんでした。']);
$fields = ['research_goal', 'research_background', 'research_content'];
$values = [];
foreach ($fields as $field) {
    $value = $body[$field] ?? '';
    if (!is_string($value)) overview_response(400, ['success' => false, 'error' => '入力内容の形式が正しくありません。']);
    $value = trim($value);
    if (mb_strlen($value, 'UTF-8') > 20000) overview_response(400, ['success' => false, 'error' => '各項目は20,000文字以内で入力してください。']);
    $values[] = $value;
}

$userId = (int)$_SESSION['USERID'];
$mapId = (int)$_SESSION['MAPID'];
$ownerStmt = $mysqli->prepare('SELECT map_id FROM maps WHERE map_id = ? AND user_id = ? AND deleted = 0 LIMIT 1');
if (!$ownerStmt) overview_response(500, ['success' => false, 'error' => 'マップを確認できませんでした。']);
$ownerStmt->bind_param('ii', $mapId, $userId);
$ownerStmt->execute();
$ownerStmt->store_result();
$isOwner = $ownerStmt->num_rows > 0;
$ownerStmt->close();
if (!$isOwner) overview_response(403, ['success' => false, 'error' => 'このマップの研究概要を編集する権限がありません。']);

$stmt = $mysqli->prepare('INSERT INTO map_research_overviews (map_id, research_goal, research_background, research_content, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW()) ON DUPLICATE KEY UPDATE research_goal = VALUES(research_goal), research_background = VALUES(research_background), research_content = VALUES(research_content), updated_at = NOW()');
if (!$stmt) overview_response(500, ['success' => false, 'error' => '研究概要を保存できませんでした。データベース変更が適用されているか確認してください。']);
$stmt->bind_param('isss', $mapId, $values[0], $values[1], $values[2]);
if (!$stmt->execute()) {
    $stmt->close();
    overview_response(500, ['success' => false, 'error' => '研究概要を保存できませんでした。']);
}
$stmt->close();

overview_response(200, [
    'success' => true,
    'message' => '研究概要を保存しました。',
    'overview' => [
        'research_goal' => $values[0],
        'research_background' => $values[1],
        'research_content' => $values[2]
    ]
]);
