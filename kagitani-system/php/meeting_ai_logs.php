<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

function meeting_log_respond($status, $body) {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    meeting_log_respond(405, ['success' => false, 'error' => 'POSTで送信してください。']);
}
if (empty($_SESSION['USERID']) || empty($_SESSION['MAPID'])) {
    meeting_log_respond(401, ['success' => false, 'error' => 'ログインまたは研究マップを確認できません。']);
}
if (empty($_SESSION['MEETING_AI_LOG_CSRF']) || !hash_equals($_SESSION['MEETING_AI_LOG_CSRF'], (string)($_POST['csrf_token'] ?? ''))) {
    meeting_log_respond(403, ['success' => false, 'error' => '画面を再読み込みしてから、もう一度お試しください。']);
}

require_once __DIR__ . '/connect_db.php';
$userId = (string)$_SESSION['USERID'];
$mapId = (int)$_SESSION['MAPID'];
$owner = $mysqli->prepare('SELECT map_id FROM maps WHERE map_id = ? AND user_id = ? AND deleted = 0 LIMIT 1');
if (!$owner) meeting_log_respond(500, ['success' => false, 'error' => '研究マップを確認できませんでした。']);
$owner->bind_param('is', $mapId, $userId);
$owner->execute();
$isOwner = $owner->get_result()->fetch_assoc();
$owner->close();
if (!$isOwner) meeting_log_respond(403, ['success' => false, 'error' => 'この研究マップを操作する権限がありません。']);

$action = (string)($_POST['action'] ?? '');
if ($action === 'list') {
    $stmt = $mysqli->prepare('SELECT log_uuid, meeting_name, source_filename, source_format, transcript_count, created_at FROM meeting_ai_logs WHERE user_id = ? AND map_id = ? ORDER BY created_at DESC');
    if (!$stmt) meeting_log_respond(500, ['success' => false, 'error' => '保存ログを読み込めませんでした。']);
    $stmt->bind_param('si', $userId, $mapId);
    $stmt->execute();
    $result = $stmt->get_result();
    $logs = [];
    while ($row = $result->fetch_assoc()) $logs[] = $row;
    $stmt->close();
    meeting_log_respond(200, ['success' => true, 'logs' => $logs]);
}

$logUuid = trim((string)($_POST['log_uuid'] ?? ''));
if ($action === 'detail') {
    $stmt = $mysqli->prepare('SELECT log_uuid, meeting_name, source_filename, source_format, transcript_count, created_at, transcripts_json FROM meeting_ai_logs WHERE log_uuid = ? AND user_id = ? AND map_id = ? LIMIT 1');
    if (!$stmt) meeting_log_respond(500, ['success' => false, 'error' => '保存ログを読み込めませんでした。']);
    $stmt->bind_param('ssi', $logUuid, $userId, $mapId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) meeting_log_respond(404, ['success' => false, 'error' => 'ログが見つからないか、閲覧権限がありません。']);
    $transcripts = json_decode($row['transcripts_json'], true);
    meeting_log_respond(200, ['success' => true, 'log' => [
        'log_uuid' => $row['log_uuid'],
        'meeting_name' => $row['meeting_name'],
        'source_filename' => $row['source_filename'],
        'source_format' => $row['source_format'],
        'transcript_count' => (int)$row['transcript_count'],
        'created_at' => $row['created_at'],
        'transcripts' => is_array($transcripts) ? $transcripts : []
    ]]);
}

if ($action === 'delete') {
    if (!preg_match('/^[0-9a-f-]{36}$/i', $logUuid)) meeting_log_respond(400, ['success' => false, 'error' => 'ログIDが正しくありません。']);
    $stmt = $mysqli->prepare('DELETE FROM meeting_ai_logs WHERE log_uuid = ? AND user_id = ? AND map_id = ?');
    if (!$stmt) meeting_log_respond(500, ['success' => false, 'error' => 'ログを削除できませんでした。']);
    $stmt->bind_param('ssi', $logUuid, $userId, $mapId);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();
    if (!$deleted) meeting_log_respond(404, ['success' => false, 'error' => 'ログが見つからないか、削除権限がありません。']);
    meeting_log_respond(200, ['success' => true]);
}

if ($action !== 'upload') meeting_log_respond(400, ['success' => false, 'error' => '操作が正しくありません。']);
if (!isset($_FILES['meeting_file']) || !is_array($_FILES['meeting_file'])) meeting_log_respond(400, ['success' => false, 'error' => 'XML・PDF・DOCXファイルを選択してください。']);
$file = $_FILES['meeting_file'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
    meeting_log_respond(400, ['success' => false, 'error' => 'アップロードに失敗しました。ファイルサイズと送信状態を確認してください。']);
}
if ((int)$file['size'] <= 0 || (int)$file['size'] > 20 * 1024 * 1024) meeting_log_respond(413, ['success' => false, 'error' => 'ファイルは20 MB以下のものを選択してください。']);
$originalName = basename(str_replace('\\', '/', (string)$file['name']));
$sourceFormat = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
if (!in_array($sourceFormat, ['xml', 'pdf', 'docx'], true)) meeting_log_respond(415, ['success' => false, 'error' => 'XML・PDF・Word（.docx）に対応しています。']);
$originalFile = file_get_contents($file['tmp_name']);
if ($originalFile === false) meeting_log_respond(400, ['success' => false, 'error' => 'アップロードしたファイルを読み取れませんでした。']);
$xml = null;
$transcripts = [];
$meetingName = pathinfo($originalName, PATHINFO_FILENAME);
require_once __DIR__ . '/meeting_document_extractors.php';
@set_time_limit(120);
if ($sourceFormat === 'xml') {
    $xml = $originalFile;
$xml = file_get_contents($file['tmp_name']);
if ($xml === false || !mb_check_encoding($xml, 'UTF-8')) {
    meeting_log_respond(400, ['success' => false, 'error' => 'UTF-8形式のXMLを読み取れませんでした。']);
}
if (preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', $xml)) {
    meeting_log_respond(400, ['success' => false, 'error' => 'DOCTYPEまたはENTITYを含むXMLは安全のため読み込めません。']);
}

$previousSetting = libxml_use_internal_errors(true);
$document = new DOMDocument();
$document->resolveExternals = false;
$document->substituteEntities = false;
$loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT);
libxml_clear_errors();
libxml_use_internal_errors($previousSetting);
if (!$loaded || !$document->documentElement || !$document->documentElement->hasChildNodes()) {
    meeting_log_respond(400, ['success' => false, 'error' => 'XMLの形式を確認できませんでした。']);
}

$xpath = new DOMXPath($document);
$transcriptsContainers = $xpath->query('//*[local-name()="Transcripts"]');
if (!$transcriptsContainers || $transcriptsContainers->length !== 1) {
    meeting_log_respond(400, ['success' => false, 'error' => 'XML内のTranscriptsを一意に特定できません。']);
}
$transcriptsContainer = $transcriptsContainers->item(0);
$transcripts = [];
$combinedLength = 0;
foreach ($transcriptsContainer->childNodes as $transcriptNode) {
    if (!$transcriptNode instanceof DOMElement || $transcriptNode->localName !== 'Transcript') continue;
    $userElement = null;
    $textElement = null;
    foreach ($transcriptNode->childNodes as $part) {
        if (!$part instanceof DOMElement) continue;
        if ($part->localName === 'User') $userElement = $part;
        if ($part->localName === 'Text') $textElement = $part;
    }
    $text = $textElement ? trim($textElement->textContent) : '';
    if ($text === '') continue;
    $combinedLength += mb_strlen($text, 'UTF-8');
    if ($combinedLength > 100000) meeting_log_respond(413, ['success' => false, 'error' => '発話テキストの合計が10万文字を超えています。']);
    $transcripts[] = [
        'index' => count($transcripts) + 1,
        'timestamp' => $transcriptNode->getAttribute('timestamp'),
        'speaker_id' => $userElement ? $userElement->getAttribute('id') : '',
        'speaker' => $userElement ? trim($userElement->textContent) : '',
        'text' => $text
    ];
}
if (!$transcripts) meeting_log_respond(400, ['success' => false, 'error' => 'Transcripts内に本文Textを含むTranscriptが見つかりません。']);
    $roomNames = $xpath->query('//*[local-name()="RoomInfo"]/*[local-name()="Name"]');
    if ($roomNames && $roomNames->length > 0 && trim($roomNames->item(0)->textContent) !== '') $meetingName = trim($roomNames->item(0)->textContent);
} elseif ($sourceFormat === 'docx') {
    if (substr($originalFile, 0, 2) !== 'PK') meeting_log_respond(400, ['success' => false, 'error' => 'Wordファイル（DOCX）として認識できません。']);
    try { $extracted = meeting_document_parse_docx($file['tmp_name']); }
    catch (Throwable $error) { meeting_log_respond(400, ['success' => false, 'error' => $error->getMessage()]); }
    $transcripts = $extracted['items'];
} else {
    if (substr($originalFile, 0, 5) !== '%PDF-') meeting_log_respond(400, ['success' => false, 'error' => 'PDFファイルとして認識できません。']);
    try { $extracted = meeting_document_parse_pdf($file['tmp_name']); }
    catch (Throwable $error) { meeting_log_respond(400, ['success' => false, 'error' => $error->getMessage()]); }
    $transcripts = $extracted['items'];
}
$meetingName = mb_substr($meetingName, 0, 255, 'UTF-8');
$filename = mb_substr($originalName, 0, 255, 'UTF-8');
$transcriptsJson = json_encode($transcripts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($transcriptsJson === false) meeting_log_respond(400, ['success' => false, 'error' => '発話データを保存用形式に変換できませんでした。']);
$transcriptCount = count($transcripts);
$analysisNotice = (string)($extracted['notice'] ?? '');
$uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0x0fff) | 0x4000, random_int(0, 0x3fff) | 0x8000, random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff));
$createdAt = date('Y-m-d H:i:s');
$originalDocument = $sourceFormat === 'xml' ? null : $originalFile;
$stmt = $mysqli->prepare('INSERT INTO meeting_ai_logs (log_uuid, user_id, map_id, meeting_name, source_filename, source_format, original_xml, original_file, transcripts_json, transcript_count, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
if (!$stmt) meeting_log_respond(500, ['success' => false, 'error' => 'ログ保存の準備に失敗しました。DBマイグレーションの適用状態を確認してください。']);
$stmt->bind_param('ssisssbssis', $uuid, $userId, $mapId, $meetingName, $filename, $sourceFormat, $xml, $originalDocument, $transcriptsJson, $transcriptCount, $createdAt);
if ($originalDocument !== null) $stmt->send_long_data(7, $originalDocument);
if (!$stmt->execute()) {
    error_log('Meeting document log insert failed: ' . $stmt->error);
    $stmt->close();
    meeting_log_respond(500, ['success' => false, 'error' => '資料を保存できませんでした。']);
}
$stmt->close();
meeting_log_respond(200, ['success' => true, 'log' => [
    'log_uuid' => $uuid,
    'meeting_name' => $meetingName,
    'source_filename' => $filename,
    'source_format' => $sourceFormat,
    'transcript_count' => $transcriptCount,
    'analysis_notice' => $analysisNotice,
    'created_at' => $createdAt
]]);
