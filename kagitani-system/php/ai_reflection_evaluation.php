<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

function respond($status, $body) {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(405, ['success' => false, 'error' => 'POSTで送信してください。']);
if (empty($_SESSION['USERID'])) respond(401, ['success' => false, 'error' => 'ログイン状態を確認できません。']);

$configPath = dirname(__DIR__, 2) . '/php/sso_local.php';
$config = is_file($configPath) ? require $configPath : [];
$apiKey = is_array($config) ? ($config['ai_api_key'] ?? '') : '';
if (!$apiKey) $apiKey = getenv('OPENAI_API_KEY') ?: ($_SERVER['OPENAI_API_KEY'] ?? '');
if (!$apiKey) respond(503, ['success' => false, 'error' => '生成AIのAPIキーが設定されていません。']);
if (!function_exists('curl_init')) respond(500, ['success' => false, 'error' => 'PHP cURL拡張が必要です。']);

$request = json_decode(file_get_contents('php://input'), true);
$reflection = is_array($request) ? ($request['reflection'] ?? null) : null;
if (!is_array($reflection)) respond(400, ['success' => false, 'error' => '振り返り内容がありません。']);

$clip = function ($value, $limit = 1500) {
    if (is_array($value)) $value = implode('、', array_map('strval', $value));
    return mb_substr(trim((string)$value), 0, $limit);
};
$lessons = [];
foreach (array_slice(is_array($reflection['lessons'] ?? null) ? $reflection['lessons'] : [], 0, 8) as $index => $lesson) {
    if (!is_array($lesson)) continue;
    $lessonText = $lesson['lesson'] ?? ($lesson['lesson_learned'] ?? ($lesson['application'] ?? ''));
    $lessons[] = [
        'lesson' => $clip($lessonText),
        'lesson_entered' => trim((string)$lessonText) !== '',
        'why_important' => $clip($lesson['why_important'] ?? ''),
        'opportunity' => $clip($lesson['opportunity'] ?? '')
    ];
}
$data = [
    'emotion_reflection' => $clip($reflection['emotion_text'] ?? ($reflection['emotion'] ?? ''), 1200),
    'went_well' => $clip($reflection['went_well'] ?? ''),
    'went_well_reason' => $clip($reflection['went_well_reason'] ?? ''),
    'did_not_go_well' => $clip($reflection['did_not_go_well'] ?? ''),
    'did_not_go_well_reason' => $clip($reflection['did_not_go_well_reason'] ?? ''),
    'lessons' => $lessons
];
$researchOverview = [
    'research_goal' => '',
    'research_background' => '',
    'research_content' => ''
];
if (!empty($_SESSION['MAPID'])) {
    try {
        require_once __DIR__ . '/connect_db.php';
        $mapId = (int)$_SESSION['MAPID'];
        $overviewStmt = $mysqli->prepare('SELECT research_goal, research_background, research_content FROM map_research_overviews WHERE map_id = ? LIMIT 1');
        if ($overviewStmt) {
            $overviewStmt->bind_param('i', $mapId);
            $overviewStmt->execute();
            $overviewResult = $overviewStmt->get_result();
            $overviewRow = $overviewResult ? $overviewResult->fetch_assoc() : null;
            if ($overviewRow) {
                $researchOverview = [
                    'research_goal' => $clip($overviewRow['research_goal'] ?? '', 3000),
                    'research_background' => $clip($overviewRow['research_background'] ?? '', 5000),
                    'research_content' => $clip($overviewRow['research_content'] ?? '', 5000)
                ];
            }
            $overviewStmt->close();
        }
    } catch (Throwable $e) {
        error_log('Research overview could not be loaded for reflection evaluation: ' . $e->getMessage());
    }
}
$data['research_overview'] = $researchOverview;
$language = (($request['language'] ?? 'ja') === 'en') ? '英語' : '日本語';
$instructions = 'あなたは初学者の行動研究後の振り返りを支援します。入力に含まれる各項目を個別に評価し、評価結果・根拠・改善案を返してください。本人が自由記述した感情は正誤や良し悪しで評価しません。感情と今回の経験とのつながりが記述されていれば、その記述内容を根拠として扱ってください。根拠には入力中の表現を短く引用するか、記述がなければその旨を書いてください。入力にない出来事、原因、意図を作らず、不確かな因果を断定しないでください。research_overviewは研究の背景情報です。振り返り記述の評価根拠そのものとは区別し、主に教訓と研究目標とのつながり、今後の活用可能性を考える際の文脈として使ってください。研究概要に書かれていない今回の行動や結果を推測してはいけません。lessons配列のlessonまたはlesson_learned欄に文字が入っている場合、その教訓は記入済みです。「教訓が記入されていない」「教訓が空欄」と判定してはいけません。その文章を教訓として扱い、内容の具体性や経験とのつながりを評価してください。lesson_enteredがtrueなら必ず記入済みとして評価します。段階対応は、感情=感情・思考、うまくいった/いかなかった点=評価、その理由=分析、「今後意識したいこと」と「なぜ教訓が大切か」=結論のまとまり、活用場面=行動計画とします。結論二項目は分析的説明を含んでもこの支援では結論に分類します。空欄も各項目として評価し、改善案は書き手が自分で補える具体的な方向として示してください。文章の巧拙や長さで採点せず、確認できる/一部確認できる/記述から読み取れない、のいずれかで判定します。回答は' . $language . '。';
$instructions = str_replace(
    '入力に含まれる各項目を個別に評価し、評価結果・根拠・改善案を返してください。',
    '入力に含まれる各項目を個別に評価し、評価結果・根拠・改善案を返してください。画面の表示言語にかかわらず、itemsのitem名は以下の日本語固定ラベルをそのまま使ってください：「感情」「うまくいった点」「うまくいった理由」「うまくいかなかった点」「うまくいかなかった理由」。教訓項目は番号を付けて「教訓 #1：今後意識したいこと」「教訓 #1：大切な理由」「教訓 #1：次に活用できる場面」の形式にしてください。教訓が複数ある場合は番号を変えて同じ形式を使ってください。',
    $instructions
);
$instructions = str_replace('確認できる/一部確認できる/記述から読み取れない', '確認できる/一部確認できる/確認できない', $instructions);
$instructions .= ' itemsには各項目のitem名に加え、表示先を特定するfield識別子を必ず含めてください。fieldは emotion, went_well, went_well_reason, did_not_go_well, did_not_go_well_reason, lesson_focus, lesson_why, lesson_opportunity のいずれかです。教訓項目は入力配列の何番目かを0から数えたlesson_indexで示し、教訓以外の項目はlesson_indexを0にしてください。statusは確認できる、一部確認できる、確認できないの三段階を使ってください。';
$schema = [
    'type' => 'object',
    'properties' => [
        'summary' => ['type' => 'string'],
        'items' => ['type' => 'array', 'items' => [
            'type' => 'object',
            'properties' => [
                'item' => ['type' => 'string'],
                'field' => ['type' => 'string', 'enum' => ['emotion', 'went_well', 'went_well_reason', 'did_not_go_well', 'did_not_go_well_reason', 'lesson_focus', 'lesson_why', 'lesson_opportunity']],
                'lesson_index' => ['type' => 'integer'],
                'status' => ['type' => 'string', 'enum' => ['確認できる', '一部確認できる', '確認できない']],
                'assessment' => ['type' => 'string'],
                'evidence' => ['type' => 'string'],
                'suggestion' => ['type' => 'string']
            ],
            'required' => ['item', 'field', 'lesson_index', 'status', 'assessment', 'evidence', 'suggestion'],
            'additionalProperties' => false
        ]],
        'coherence' => [
            'type' => 'object',
            'properties' => [
                'status' => ['type' => 'string', 'enum' => ['つながりが明確', '一部つながりがある', 'つながりが読み取りにくい']],
                'assessment' => ['type' => 'string'],
                'evidence' => ['type' => 'string'],
                'suggestion' => ['type' => 'string']
            ],
            'required' => ['status', 'assessment', 'evidence', 'suggestion'],
            'additionalProperties' => false
        ]
    ],
    'required' => ['summary', 'items', 'coherence'],
    'additionalProperties' => false
];
$payload = [
    'model' => getenv('OPENAI_MODEL') ?: 'gpt-4.1-mini',
    'store' => false,
    'instructions' => $instructions,
    'input' => "次の振り返り記述を評価してください。\n" . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
    'text' => ['format' => ['type' => 'json_schema', 'name' => 'reflection_evaluation', 'strict' => true, 'schema' => $schema]]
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
if ($response === false) respond(502, ['success' => false, 'error' => '生成AIへの通信に失敗しました。' . $curlError]);
$decoded = json_decode($response, true);
if ($status < 200 || $status >= 300) {
    $message = is_array($decoded) ? (string)($decoded['error']['message'] ?? '') : '';
    error_log('AI reflection evaluation API error (' . $status . '): ' . $message);
    respond(502, ['success' => false, 'error' => 'AI評価に失敗しました（HTTP ' . $status . '）。']);
}
$outputText = '';
foreach (($decoded['output'] ?? []) as $output) foreach (($output['content'] ?? []) as $part) if (($part['type'] ?? '') === 'output_text') $outputText .= $part['text'] ?? '';
$result = json_decode($outputText, true);
if (!is_array($result) || !isset($result['items'], $result['coherence'])) respond(502, ['success' => false, 'error' => 'AIの評価結果を読み取れませんでした。']);
respond(200, ['success' => true, 'summary' => $result['summary'] ?? '', 'items' => $result['items'], 'coherence' => $result['coherence']]);
