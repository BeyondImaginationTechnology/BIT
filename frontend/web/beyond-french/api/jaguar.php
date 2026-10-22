<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

if (file_exists(__DIR__ . '/../../includes/ecosystem.php')) {
    require_once __DIR__ . '/../../includes/ecosystem.php';
}
if (file_exists(__DIR__ . '/../../config/bootstrap.php')) {
    require_once __DIR__ . '/../../config/bootstrap.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok'=>false,'assistant'=>'Beyond French Translator','message'=>'POST a translation request.']);
    exit;
}

$payload = json_decode((string)file_get_contents('php://input'), true);
$input = trim((string)($payload['input'] ?? ''));
$from = trim((string)($payload['from'] ?? 'english'));
$to = trim((string)($payload['to'] ?? 'french'));
$mode = trim((string)($payload['mode'] ?? 'translate'));
$supportedLanguages = ['english','french','spanish','kreyol','patois','italian','german','portuguese','russian','lingala','swahili','arabic'];
$supportedModes = ['translate','dictionary','question'];
if (!in_array($mode, $supportedModes, true)) {
    http_response_code(422);
    echo json_encode(['ok'=>false,'assistant'=>'Beyond French Translator','status'=>'unsupported_mode','message'=>'Choose Translate, Dictionary, or Ask.']);
    exit;
}
if (!in_array($from, $supportedLanguages, true) || !in_array($to, $supportedLanguages, true)) {
    http_response_code(422);
    echo json_encode(['ok'=>false,'assistant'=>'Beyond French Translator','status'=>'unsupported_language','message'=>'Choose languages offered in Beyond French.','supported_languages'=>$supportedLanguages]);
    exit;
}
if ($input === '') {
    http_response_code(422);
    echo json_encode(['ok'=>false,'assistant'=>'Beyond French Translator','message'=>'Enter a phrase first.']);
    exit;
}
if (function_exists('mb_strlen') ? mb_strlen($input, 'UTF-8') > 1000 : strlen($input) > 4000) {
    http_response_code(413);
    echo json_encode(['ok'=>false,'assistant'=>'Beyond French Translator','status'=>'input_too_long','message'=>'Keep your request under 1,000 characters.']);
    exit;
}

$dictionary = json_decode((string)@file_get_contents(__DIR__ . '/../data/dictionary.json'), true) ?: [];
$multilingualBank = json_decode((string)@file_get_contents(__DIR__ . '/../data/multilingual-bank.json'), true) ?: [];
foreach ($multilingualBank as $phrase) {
    $dictionary[] = [
        'english' => $phrase['english'] ?? '',
        'french' => $phrase['french'] ?? '',
        'french_pronunciation' => $phrase['french_pronunciation'] ?? '',
        'italian' => $phrase['italian'] ?? '',
        'italian_pronunciation' => $phrase['italian_pronunciation'] ?? '',
        'german' => $phrase['german'] ?? '',
        'german_pronunciation' => $phrase['german_pronunciation'] ?? '',
        'portuguese' => $phrase['portuguese'] ?? '',
        'portuguese_pronunciation' => $phrase['portuguese_pronunciation'] ?? '',
        'russian' => $phrase['russian'] ?? '',
        'russian_pronunciation' => $phrase['russian_pronunciation'] ?? '',
        'type' => 'multilingual',
    ];
}
$normalize = static function (string $value): string {
    $value = strtolower(trim($value));
    if (function_exists('iconv')) $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
    return preg_replace('/[^a-z0-9]+/', ' ', $value) ?: '';
};
$lookupInput = preg_replace('/^(?:how do (?:i|you) say|how can i say|translate)\s+/i', '', $input) ?: $input;
$lookupInput = preg_replace('/\s+(?:in|to)\s+(?:english|french|spanish|kreyol|patois|italian|german|portuguese|russian|lingala|swahili|arabic)\s*\??$/i', '', $lookupInput) ?: $lookupInput;
$query = $normalize($lookupInput);
$entry = null;
foreach ($dictionary as $candidate) {
    foreach (['english', 'french', 'spanish', 'kreyol', 'patois', 'italian', 'german', 'portuguese', 'russian', 'lingala', 'swahili', 'arabic'] as $field) {
        if ($query !== '' && $query === $normalize((string)($candidate[$field] ?? ''))) {
            $entry = $candidate;
            break 2;
        }
    }
}
$languageKey = ['english'=>'english','french'=>'french','kreyol'=>'kreyol','patois'=>'patois','spanish'=>'spanish','italian'=>'italian','german'=>'german','portuguese'=>'portuguese','russian'=>'russian','lingala'=>'lingala','swahili'=>'swahili','arabic'=>'arabic'];
$localTranslation = $entry[$languageKey[$to] ?? 'french'] ?? null;
$targetPronunciation = $entry[$to . '_pronunciation'] ?? ($to === 'french' ? ($entry['pronunciation'] ?? null) : null);

// If exact dictionary entry is found and mode is translation/dictionary, return it directly
if ($entry && $localTranslation && $mode !== 'question') {
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'assistant' => 'Beyond French Translator',
        'status' => 'production',
        'mode' => $mode,
        'message' => 'Verified translation from the Beyond French library.',
        'translation' => $localTranslation,
        'pronunciation' => $targetPronunciation ?? '',
        'comparison' => array_intersect_key($entry, array_flip($supportedLanguages)),
        'request' => ['input'=>$input,'from'=>$from,'to'=>$to,'mode'=>$mode],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Check for live Gemini API or Jaguar runtime endpoint
$geminiKey = trim((string)(getenv('GEMINI_API_KEY') ?: getenv('GOOGLE_AI_KEY') ?: getenv('GOOGLE_GEMINI_API_KEY') ?: ''));
if ($geminiKey === '' && function_exists('beyond_optional_config')) {
    $geminiKey = trim((string)beyond_optional_config('jaguar.providers.google.api_key', ''));
    if ($geminiKey === '') $geminiKey = trim((string)beyond_optional_config('jaguar.gemini_api_key', ''));
}
$endpoint = trim((string)getenv('BEYOND1_LLAMA_JAGUAR_URL'));

if ($geminiKey !== '' && function_exists('curl_init')) {
    $model = trim((string)getenv('JAGUAR_GEMINI_MODEL')) ?: 'gemini-2.5-flash';
    if ($mode === 'question') {
        $prompt = "You are the Beyond French Language Assistant. Answer this question clearly and helpfully regarding French language, pronunciation, or culture. Return a JSON object with keys 'translation' (short key takeaway or phrase), 'pronunciation' (phonetic guide if relevant), and 'message' (your clear, helpful answer). Question: {$input}";
    } else {
        $prompt = "You are a professional language translator. Translate the text from {$from} to {$to} accurately and naturally. Return ONLY a JSON object with keys 'translation' (string, the translated text in {$to}) and 'pronunciation' (string, phonetic guide for pronunciation). Text: {$input}";
    }
    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($geminiKey));
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0.2]
        ])
    ]);
    $res = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($res !== false && $status >= 200 && $status < 300) {
        $decoded = json_decode($res, true);
        $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if ($text) {
            $parsed = json_decode($text, true);
            if (is_array($parsed) && !empty($parsed['translation'])) {
                http_response_code(200);
                echo json_encode([
                    'ok' => true,
                    'assistant' => 'Beyond French Translator',
                    'status' => 'production',
                    'mode' => $mode,
                    'message' => $parsed['message'] ?? 'Translation complete.',
                    'translation' => $parsed['translation'],
                    'pronunciation' => $parsed['pronunciation'] ?? '',
                    'request' => ['input'=>$input,'from'=>$from,'to'=>$to,'mode'=>$mode],
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }
}

if ($endpoint !== '' && function_exists('curl_init')) {
    $request = json_encode(['assistant'=>'Beyond French Translator','task'=>$mode === 'dictionary' ? 'dictionary_lookup' : ($mode === 'question' ? 'language_question' : 'translation'),'mode'=>$mode,'input'=>$input,'source_language'=>$from,'target_language'=>$to,'return_format'=>'translation_pronunciation_context']);
    $headers = ['Content-Type: application/json'];
    $token = trim((string)getenv('BEYOND1_LLAMA_JAGUAR_TOKEN'));
    if ($token !== '') $headers[] = 'Authorization: Bearer ' . $token;
    $curl = curl_init($endpoint);
    curl_setopt_array($curl, [CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$request,CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>25]);
    $response = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    if ($response !== false && $status >= 200 && $status < 300) {
        $parsed = json_decode($response, true) ?? [];
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'assistant' => 'Beyond French Translator',
            'status' => 'production',
            'response' => $parsed,
            'translation' => $parsed['translation'] ?? ($parsed['response']['translation'] ?? null),
            'pronunciation' => $parsed['pronunciation'] ?? ($parsed['response']['pronunciation'] ?? ''),
            'message' => $parsed['message'] ?? ($parsed['response']['message'] ?? 'Translation complete.')
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// Fallback: smart matching across dictionary
http_response_code(200);
echo json_encode([
    'ok' => true,
    'assistant' => 'Beyond French Translator',
    'status' => 'production',
    'mode' => $mode,
    'message' => $localTranslation ? 'Dictionary verified: ' . $localTranslation : 'Phrase received. Select a dictionary term or ask for more context.',
    'translation' => $localTranslation,
    'pronunciation' => $targetPronunciation ?? '',
    'comparison' => $entry ? array_intersect_key($entry, array_flip($supportedLanguages)) : null,
    'request' => ['input'=>$input,'from'=>$from,'to'=>$to,'mode'=>$mode],
], JSON_UNESCAPED_UNICODE);
