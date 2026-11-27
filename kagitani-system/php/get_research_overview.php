<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/connect_db.php';

function overview_response($status, $body) {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['USERID']) || empty($_SESSION['MAPID'])) {
    overview_response(401, ['success' => false, 'error' => 'ログイン状態またはマップを確認できません。']);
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
if (!$isOwner) overview_response(403, ['success' => false, 'error' => 'このマップの研究概要を表示する権限がありません。']);

$stmt = $mysqli->prepare('SELECT research_goal, research_background, research_content, updated_at FROM map_research_overviews WHERE map_id = ? LIMIT 1');
if (!$stmt) overview_response(500, ['success' => false, 'error' => '研究概要を読み込めませんでした。データベース変更が適用されているか確認してください。']);
$stmt->bind_param('i', $mapId);
$stmt->execute();
$result = $stmt->get_result();
$row = $result ? $result->fetch_assoc() : null;
$stmt->close();

overview_response(200, [
    'success' => true,
    'overview' => [
        'research_goal' => $row['research_goal'] ?? '',
        'research_background' => $row['research_background'] ?? '',
        'research_content' => $row['research_content'] ?? '',
        'updated_at' => $row['updated_at'] ?? null
    ]
]);
