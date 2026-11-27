<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

function hint_respond($status, $body) {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') hint_respond(405, ['success' => false, 'error' => 'POSTで送信してください。']);
if (empty($_SESSION['USERID'])) hint_respond(401, ['success' => false, 'error' => 'ログイン状態を確認できません。']);

$configPath = dirname(__DIR__, 2) . '/php/sso_local.php';
$config = is_file($configPath) ? require $configPath : [];
$apiKey = is_array($config) ? ($config['ai_api_key'] ?? '') : '';
if (!$apiKey) $apiKey = getenv('OPENAI_API_KEY') ?: ($_SERVER['OPENAI_API_KEY'] ?? '');
if (!$apiKey) hint_respond(503, ['success' => false, 'error' => '生成AIのAPIキーが設定されていません。']);
if (!function_exists('curl_init')) hint_respond(500, ['success' => false, 'error' => 'PHP cURL拡張が必要です。']);

$request = json_decode(file_get_contents('php://input'), true);
if (!is_array($request)) hint_respond(400, ['success' => false, 'error' => 'リクエスト内容を読み取れません。']);
$field = $request['field'] ?? '';
$fieldLabels = [
    'went_well' => 'うまくいった点',
    'did_not_go_well' => 'うまくいかなかった点',
    'lesson' => '今後の活動で意識したいこと（教訓）',
    'why_important' => 'その教訓が大切だと考える理由',
    'opportunity' => 'その教訓を活用できる場面'
];
if (!isset($fieldLabels[$field])) hint_respond(400, ['success' => false, 'error' => '対象項目が正しくありません。']);
$clip = function ($value, $limit = 1500) {
    if (is_array($value)) $value = implode('、', array_map('strval', $value));
    return mb_substr(trim((string)$value), 0, $limit);
};
$context = is_array($request['context'] ?? null) ? $request['context'] : [];
$data = [
    'target' => $fieldLabels[$field],
    'current_text' => $clip($request['current_text'] ?? ''),
    'node_title' => $clip($context['node_title'] ?? '', 500),
    'node_description' => $clip($context['node_description'] ?? '', 1500),
    'emotions' => array_slice(is_array($context['emotions'] ?? null) ? $context['emotions'] : [], 0, 12),
    'went_well' => $clip($context['went_well'] ?? ''),
    'went_well_reason' => $clip($context['went_well_reason'] ?? ''),
    'did_not_go_well' => $clip($context['did_not_go_well'] ?? ''),
    'did_not_go_well_reason' => $clip($context['did_not_go_well_reason'] ?? ''),
    'lessons' => []
];
foreach (array_slice(is_array($context['lessons'] ?? null) ? $context['lessons'] : [], 0, 8) as $lesson) {
    if (!is_array($lesson)) continue;
    $data['lessons'][] = [
        'lesson' => $clip($lesson['lesson'] ?? '', 800),
        'why_important' => $clip($lesson['why_important'] ?? '', 800),
        'opportunity' => $clip($lesson['opportunity'] ?? '', 800)
    ];
}
$data['research_overview'] = ['research_goal' => '', 'research_background' => '', 'research_content' => ''];
if (!empty($_SESSION['MAPID'])) {
    try {
        require_once __DIR__ . '/connect_db.php';
        $mapId = (int)$_SESSION['MAPID'];
        $stmt = $mysqli->prepare('SELECT research_goal, research_background, research_content FROM map_research_overviews WHERE map_id = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('i', $mapId);
            $stmt->execute();
            $result = $stmt->get_result();
            $overview = $result ? $result->fetch_assoc() : null;
            if ($overview) {
                $data['research_overview'] = [
                    'research_goal' => $clip($overview['research_goal'] ?? '', 2000),
                    'research_background' => $clip($overview['research_background'] ?? '', 2500),
                    'research_content' => $clip($overview['research_content'] ?? '', 2500)
                ];
            }
            $stmt->close();
        }
    } catch (Throwable $e) {
        error_log('Research overview could not be loaded for reflection hint: ' . $e->getMessage());
    }
}

$language = (($request['language'] ?? 'ja') === 'en') ? '英語' : '日本語';
$instructions = 'あなたは初学者が行動研究の振り返りを自分で深めるための学習支援者です。指定された対象項目を書くための、考える視点と問いを3つ提案してください。各視点に、なぜ今回役立つのかという理由を付けてください。入力済みの振り返り、感情、行動ノード、教訓、研究概要を文脈として読み、既に書かれた内容と重複しないよう調整してください。教訓欄では、経験から導く教訓、その大切さの理由、今後意識したいこと、活用場面のうち、指定された欄に沿った問いを提示してください。研究概要は背景文脈としてのみ使い、今回起きた出来事・原因・意図を推測しないでください。失敗を責めず、人格ではなく行動・状況・判断に着目してください。答えを代筆したり、入力欄に貼り付ける完成文を作ったりせず、本人が経験を思い出し自分の言葉で書ける開かれた問いにしてください。現在の記述がある場合はその記述に基づく次の問いにし、ない場合は思い出す手がかりを示してください。具体例が必要な場合も事実を作らず、問いの形で示してください。' . $language . 'で、簡潔で温かい表現にしてください。';
$schema = [
    'type' => 'object',
    'properties' => [
        'introduction' => ['type' => 'string'],
        'perspectives' => ['type' => 'array', 'items' => [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string'],
                'question' => ['type' => 'string'],
                'reason' => ['type' => 'string']
            ],
            'required' => ['title', 'question', 'reason'],
            'additionalProperties' => false
        ]],
        'encouragement' => ['type' => 'string']
    ],
    'required' => ['introduction', 'perspectives', 'encouragement'],
    'additionalProperties' => false
];
$payload = [
    'model' => getenv('OPENAI_MODEL') ?: 'gpt-4.1-mini',
    'store' => false,
    'instructions' => $instructions,
    'input' => "次の内容を文脈として、指定項目の振り返りを促すヒントを作ってください。\n" . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
    'text' => ['format' => ['type' => 'json_schema', 'name' => 'reflection_thinking_hint', 'strict' => true, 'schema' => $schema]]
];
$curl = curl_init('https://api.openai.com/v1/responses');
curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 60,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $apiKey],
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
]);
$caBundle = is_array($config) ? trim((string)($config['ca_bundle'] ?? '')) : '';
if ($caBundle !== '' && is_file($caBundle)) curl_setopt($curl, CURLOPT_CAINFO, $caBundle);
$response = curl_exec($curl);
$curlError = curl_error($curl);
$status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);
if ($response === false) hint_respond(502, ['success' => false, 'error' => '生成AIへの通信に失敗しました。' . $curlError]);
$decoded = json_decode($response, true);
if ($status < 200 || $status >= 300) {
    $message = is_array($decoded) ? (string)($decoded['error']['message'] ?? '') : '';
    error_log('AI reflection thinking hint API error (' . $status . '): ' . $message);
    hint_respond(502, ['success' => false, 'error' => 'AIヒントの作成に失敗しました（HTTP ' . $status . '）。']);
}
$outputText = '';
foreach (($decoded['output'] ?? []) as $output) foreach (($output['content'] ?? []) as $part) if (($part['type'] ?? '') === 'output_text') $outputText .= $part['text'] ?? '';
$result = json_decode($outputText, true);
if (!is_array($result) || !isset($result['perspectives'])) hint_respond(502, ['success' => false, 'error' => 'AIヒントを読み取れませんでした。']);
hint_respond(200, ['success' => true, 'introduction' => $result['introduction'] ?? '', 'perspectives' => $result['perspectives'], 'encouragement' => $result['encouragement'] ?? '']);
