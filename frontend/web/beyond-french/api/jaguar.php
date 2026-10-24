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

// Question / Ask Mode Handler with Academy Knowledge Base
if ($mode === 'question') {
    $academyFile = __DIR__ . '/../data/academy.json';
    $academy = json_decode((string)@file_get_contents($academyFile), true) ?: [];
    $inputLower = mb_strtolower($input, 'UTF-8');

    // Rule-based common grammar & culture FAQ matches
    $foundTeaching = null;
    $foundTitle = null;
    $foundPronunciation = '';

    if (preg_match('/\b(tu|vous)\b/ui', $inputLower)) {
        $foundTitle = "Tu (Informal) vs Vous (Formal)";
        $foundTeaching = "In French, use 'vous' for formal situations, people you do not know well, elders, and groups. Use 'tu' only for friends, family members, children, and close peers.";
        $foundPronunciation = "tew vs voo";
    } elseif (preg_match('/(enchant|nice to meet)/ui', $inputLower)) {
        $foundTitle = "Enchanté / Enchantée";
        $foundTeaching = "Enchanté is written by a man and enchantée by a woman, though both sound identical (ahn-shahn-tay). Use it politely when introduced to someone new.";
        $foundPronunciation = "ahn-shahn-tay";
    } elseif (preg_match('/(gender|masculine|feminine|\ble\b|\bla\b|\bun\b|\bune\b)/ui', $inputLower)) {
        $foundTitle = "Noun Gender: Le / Un (M) vs La / Une (F)";
        $foundTeaching = "French nouns have grammatical gender. Masculine nouns use 'le' or 'un' (e.g. le café, un billet). Feminine nouns use 'la' or 'une' (e.g. la gare, une baguette).";
        $foundPronunciation = "luh / uhn vs lah / ewn";
    } elseif (preg_match('/(negative|not|pas|ne\b)/ui', $inputLower)) {
        $foundTitle = "Negation: Ne ... Pas";
        $foundTeaching = "To make a sentence negative in French, place 'ne' before the conjugated verb and 'pas' after it (e.g., 'Je ne sais pas' = I don't know). In fast casual speech, 'ne' is often dropped.";
        $foundPronunciation = "zhuh nuh say pah";
    } elseif (preg_match('/(bakery|baguette|boulangerie|bread|order)/ui', $inputLower)) {
        $foundTitle = "Une baguette, s'il vous plaît.";
        $foundTeaching = "Greeting the baker with 'Bonjour !' before ordering is a vital French custom. Then say: 'Une baguette, s'il vous plaît.' Finish with 'Merci, bonne journée !'";
        $foundPronunciation = "ewn bah-get seel voo pleh";
    } elseif (preg_match('/(bill|check|addition|pay)/ui', $inputLower)) {
        $foundTitle = "L'addition, s'il vous plaît.";
        $foundTeaching = "In France, servers will rarely bring the check until you request it so you can enjoy your table. Ask politely: 'L'addition, s'il vous plaît.'";
        $foundPronunciation = "lah-dee-syon seel voo pleh";
    } elseif (preg_match('/(metro|subway|train|station|gare)/ui', $inputLower)) {
        $foundTitle = "Où est la gare / le métro ?";
        $foundTeaching = "La gare refers to a train station, while une station or le métro refers to subway stops. Look for 'Sortie' for exits and 'Correspondance' for transfers.";
        $foundPronunciation = "oo eh lah gahr / luh may-troh";
    } else {
        // Search through Academy lessons for topic matches
        foreach (($academy['modules'] ?? []) as $mod) {
            foreach (($mod['lessons'] ?? []) as $lesson) {
                $teaching = (string)($lesson['teaching'] ?? '');
                $culture = (string)($lesson['culture'] ?? '');
                $title = (string)($lesson['title'] ?? '');
                $english = (string)($lesson['english'] ?? '');
                if (stripos($teaching . ' ' . $culture . ' ' . $title . ' ' . $english, $inputLower) !== false) {
                    $foundTitle = ($lesson['french'] ?? $title) . ' (' . ($lesson['english'] ?? '') . ')';
                    $foundTeaching = $teaching . ' ' . $culture;
                    $foundPronunciation = (string)($lesson['pronunciation'] ?? '');
                    break 2;
                }
            }
        }
    }

    if ($foundTeaching !== null) {
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'assistant' => 'Beyond French Tutor',
            'status' => 'production',
            'mode' => 'question',
            'message' => $foundTeaching,
            'translation' => $foundTitle,
            'pronunciation' => $foundPronunciation,
            'request' => ['input'=>$input,'from'=>$from,'to'=>$to,'mode'=>$mode],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// Google Translate GTX & MyMemory Live Translation Engine
$langCodes = [
    'english' => 'en',
    'french' => 'fr',
    'spanish' => 'es',
    'kreyol' => 'ht',
    'patois' => 'auto',
    'italian' => 'it',
    'german' => 'de',
    'portuguese' => 'pt',
    'russian' => 'ru',
    'lingala' => 'ln',
    'swahili' => 'sw',
    'arabic' => 'ar'
];

$fromCode = $langCodes[$from] ?? 'auto';
$toCode = $langCodes[$to] ?? 'fr';

function beyond_french_phonetics(string $french): string {
    $clean = mb_strtolower(trim($french), 'UTF-8');
    $patterns = [
        "/s'il vous pla[iî]t/ui" => "seel voo pleh",
        "/s'il te pla[iî]t/ui" => "seel tuh pleh",
        "/merci beaucoup/ui" => "mair-see boh-koo",
        "/comment allez-vous/ui" => "koh-mahn tah-lay voo",
        "/je voudrais/ui" => "zhuh voo-dreh",
        "/croissants?/ui" => "krwah-sahn",
        "/baguettes?/ui" => "bah-get",
        "/bonjour/ui" => "bohn-zhoor",
        "/bonsoir/ui" => "bohn-swahr",
        "/bonne nuit/ui" => "bun nwee",
        "/au revoir/ui" => "oh ruh-vwahr",
        "/à bientôt/ui" => "ah byan-toh",
        "/enchanté[e]?/ui" => "ahn-shahn-tay",
        "/oui/ui" => "wee",
        "/non/ui" => "nohn",
        "/s'il/ui" => "seel",
        "/vous/ui" => "voo",
        "/nous/ui" => "noo",
        "/avec/ui" => "ah-vek",
        "/pour/ui" => "poor",
        "/dans/ui" => "dahn",
        "/très/ui" => "tray",
        "/beaucoup/ui" => "boh-koo",
        "/bien/ui" => "byan",
        "/merci/ui" => "mair-see",
        "/gare/ui" => "gahr",
        "/train/ui" => "tran",
        "/billet/ui" => "bee-yay",
        "/café/ui" => "kah-fay",
        "/chaud/ui" => "shoh",
        "/eau/ui" => "oh",
        "/deux/ui" => "duh",
        "/trois/ui" => "trwah",
        "/quatre/ui" => "katr",
        "/cinq/ui" => "sank",
        "/un/ui" => "uhn",
        "/une/ui" => "ewn",
        "/le/ui" => "luh",
        "/la/ui" => "lah",
        "/les/ui" => "lay",
        "/et/ui" => "ay",
        "/ou/ui" => "oo",
        "/où/ui" => "oo",
        "/est/ui" => "eh",
        "/c'est/ui" => "say",
        "/ceci/ui" => "suh-see",
        "/cela/ui" => "suh-lah",
        "/ici/ui" => "ee-see",
        "/là/ui" => "lah"
    ];
    $trans = preg_replace(array_keys($patterns), array_values($patterns), $clean);
    return is_string($trans) ? trim($trans) : '';
}

$translatedText = null;
$debugInfo = [];

// Provider 1: Google Translate GTX
if (function_exists('curl_init')) {
    $gtxUrl = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=' . rawurlencode($fromCode) . '&tl=' . rawurlencode($toCode) . '&dt=t&q=' . rawurlencode($input);
    $ch = curl_init($gtxUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
    ]);
    $res = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $cErr = curl_error($ch);
    curl_close($ch);

    $debugInfo['gtx_status'] = $status;
    if ($cErr) $debugInfo['gtx_error'] = $cErr;

    if ($res !== false && $status === 200) {
        $gtxData = json_decode($res, true);
        if (is_array($gtxData) && !empty($gtxData[0])) {
            $translatedParts = [];
            foreach ($gtxData[0] as $segment) {
                if (is_array($segment) && !empty($segment[0])) {
                    $translatedParts[] = (string)$segment[0];
                }
            }
            $candidate = trim(implode('', $translatedParts));
            if ($candidate !== '') {
                $translatedText = $candidate;
            }
        }
    }
}

// Provider 2: MyMemory Translation API fallback
if ($translatedText === null && function_exists('curl_init')) {
    $myMemoryPair = ($fromCode === 'auto' ? 'en' : $fromCode) . '|' . $toCode;
    $mmUrl = 'https://api.mymemory.translated.net/get?q=' . rawurlencode($input) . '&langpair=' . rawurlencode($myMemoryPair);
    $ch = curl_init($mmUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_USERAGENT => 'BeyondFrench/1.0'
    ]);
    $res = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $cErr = curl_error($ch);
    curl_close($ch);

    $debugInfo['mymemory_status'] = $status;
    if ($cErr) $debugInfo['mymemory_error'] = $cErr;

    if ($res !== false && $status === 200) {
        $mmData = json_decode($res, true);
        $candidate = trim((string)($mmData['responseData']['translatedText'] ?? ''));
        if ($candidate !== '' && stripos($candidate, 'MYMEMORY WARNING') === false) {
            $translatedText = html_entity_decode($candidate, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
    }
}

if ($translatedText !== null && $translatedText !== '') {
    $phonetic = beyond_french_phonetics($translatedText);
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'assistant' => 'Beyond French Translator',
        'status' => 'production',
        'mode' => $mode,
        'message' => $mode === 'question' ? 'Here is the French expression for your question.' : 'Translation complete.',
        'translation' => $translatedText,
        'pronunciation' => $phonetic,
        'request' => ['input'=>$input,'from'=>$from,'to'=>$to,'mode'=>$mode],
    ], JSON_UNESCAPED_UNICODE);
    exit;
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
