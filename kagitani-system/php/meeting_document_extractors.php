<?php

function meeting_document_parse_xml($raw, $filename) {
    if (!mb_check_encoding($raw, 'UTF-8')) throw new RuntimeException('UTF-8形式のXMLを読み取れませんでした。');
    if (preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', $raw)) throw new RuntimeException('DOCTYPEまたはENTITYを含むXMLは安全のため読み込めません。');

    $previousSetting = libxml_use_internal_errors(true);
    $document = new DOMDocument();
    $document->resolveExternals = false;
    $document->substituteEntities = false;
    $loaded = $document->loadXML($raw, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($previousSetting);
    if (!$loaded || !$document->documentElement || !$document->documentElement->hasChildNodes()) throw new RuntimeException('XMLの形式を確認できませんでした。');

    $xpath = new DOMXPath($document);
    $containers = $xpath->query('//*[local-name()="Transcripts"]');
    if (!$containers || $containers->length !== 1) throw new RuntimeException('XML内のTranscriptsを一意に特定できません。');
    $items = [];
    $length = 0;
    foreach ($containers->item(0)->childNodes as $entry) {
        if (!$entry instanceof DOMElement || $entry->localName !== 'Transcript') continue;
        $speaker = null; $textNode = null;
        foreach ($entry->childNodes as $part) {
            if (!$part instanceof DOMElement) continue;
            if ($part->localName === 'User') $speaker = $part;
            if ($part->localName === 'Text') $textNode = $part;
        }
        $text = $textNode ? trim($textNode->textContent) : '';
        if ($text === '') continue;
        $length += mb_strlen($text, 'UTF-8');
        if ($length > 100000) throw new RuntimeException('発話テキストの合計が10万文字を超えています。');
        $items[] = ['index' => count($items) + 1, 'timestamp' => $entry->getAttribute('timestamp'), 'speaker_id' => $speaker ? $speaker->getAttribute('id') : '', 'speaker' => $speaker ? trim($speaker->textContent) : '', 'text' => $text];
    }
    if (!$items) throw new RuntimeException('Transcripts内に本文Textを含むTranscriptが見つかりません。');
    $names = $xpath->query('//*[local-name()="RoomInfo"]/*[local-name()="Name"]');
    $name = $names && $names->length ? trim($names->item(0)->textContent) : '';
    return ['meeting_name' => $name !== '' ? $name : pathinfo($filename, PATHINFO_FILENAME), 'items' => $items];
}

function meeting_document_parse_docx($path) {
    require_once __DIR__ . '/../plugins/phppresentation/vendor/pclzip/pclzip/pclzip.lib.php';
    $archive = new PclZip($path);
    $entries = $archive->listContent();
    if (!is_array($entries)) throw new RuntimeException('DOCXアーカイブを読み取れません。');
    $documentEntry = null;
    foreach ($entries as $entry) if (($entry['filename'] ?? '') === 'word/document.xml') { $documentEntry = $entry; break; }
    if (!$documentEntry || (int)($documentEntry['size'] ?? 0) > 5 * 1024 * 1024) throw new RuntimeException('Word文書の本文を確認できないか、展開後サイズが上限を超えています。');
    $extracted = $archive->extract(PCLZIP_OPT_BY_NAME, 'word/document.xml', PCLZIP_OPT_EXTRACT_AS_STRING);
    if (!is_array($extracted) || !isset($extracted[0]['content'])) throw new RuntimeException('Word文書の本文を抽出できませんでした。');
    $xml = $extracted[0]['content'];
    if (preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', $xml)) throw new RuntimeException('Word文書のXMLに安全でない定義が含まれています。');

    $previousSetting = libxml_use_internal_errors(true);
    $document = new DOMDocument();
    $document->resolveExternals = false;
    $document->substituteEntities = false;
    $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($previousSetting);
    if (!$loaded) throw new RuntimeException('Word文書の本文XMLを解析できませんでした。');
    $paragraphs = (new DOMXPath($document))->query('//*[local-name()="body"]//*[local-name()="p"]');
    $items = [];
    $length = 0;
    if ($paragraphs) foreach ($paragraphs as $paragraph) {
        $text = trim($paragraph->textContent);
        if ($text === '') continue;
        $length += mb_strlen($text, 'UTF-8');
        if ($length > 100000) throw new RuntimeException('抽出した本文が10万文字を超えています。');
        $items[] = ['index' => count($items) + 1, 'locator' => '段落 ' . (count($items) + 1), 'text' => $text];
    }
    if (!$items) throw new RuntimeException('Word文書から本文を抽出できません。');
    return ['meeting_name' => '', 'items' => $items];
}

function meeting_document_parse_pdf($path) {
    $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
    if (is_file($autoload)) require_once $autoload;
    if (!class_exists('Smalot\\PdfParser\\Parser')) throw new RuntimeException('PDF抽出ライブラリが利用できません。Composer依存関係をインストールしてください。');
    $config = new \Smalot\PdfParser\Config();
    $config->setDecodeMemoryLimit(32 * 1024 * 1024);
    $parser = new \Smalot\PdfParser\Parser([], $config);
    $pdf = $parser->parseFile($path);
    $pages = $pdf->getPages();
    $items = [];
    $length = 0;
    foreach (array_slice($pages, 0, 100) as $pageIndex => $page) {
        $text = trim($page->getText());
        if ($text === '') continue;
        $length += mb_strlen($text, 'UTF-8');
        if ($length > 100000) throw new RuntimeException('PDFから抽出した本文が10万文字を超えています。');
        $items[] = ['index' => count($items) + 1, 'locator' => 'ページ ' . ($pageIndex + 1), 'text' => $text];
    }
    if (!$items) throw new RuntimeException('PDFから本文を抽出できません。スキャン画像のみのPDFは対象外です。');
    return ['meeting_name' => '', 'items' => $items, 'notice' => count($pages) > 100 ? 'PDFの先頭100ページまでを抽出しました。' : ''];
}
