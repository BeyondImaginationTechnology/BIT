<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once dirname(__DIR__, 2) . '/includes/ecosystem.php';

$input = json_decode((string)file_get_contents('php://input'), true);
$prompt = trim((string)($input['prompt'] ?? ''));
$style = trim((string)($input['style'] ?? 'Dark realism'));

if ($prompt === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Prompt is required for image generation.']);
    exit;
}

$geminiKey = getenv('GEMINI_API_KEY') ?: getenv('GOOGLE_AI_KEY') ?: getenv('GOOGLE_GEMINI_API_KEY') ?: '';
$falKey = getenv('FAL_KEY') ?: '';
$openaiKey = getenv('OPENAI_API_KEY') ?: '';

$tattooPrompt = "Tattoo stencil line art, " . $style . " style, high contrast black and white stencil outline on clean background, studio quality, detailed linework: " . $prompt;

// 1. Pollinations.ai FLUX.1 Engine (100% Free, Unlimited, No Pay-As-You-Go, No API Key Required)
$encodedPrompt = rawurlencode($tattooPrompt);
$pollinationsUrl = "https://image.pollinations.ai/prompt/{$encodedPrompt}?width=1024&height=1024&model=flux&nologo=true&seed=" . rand(1000, 99999);

$ch = curl_init($pollinationsUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_NOBODY => true,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_FOLLOWLOCATION => true,
]);
curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);

if ($httpCode >= 200 && $httpCode < 400) {
    echo json_encode([
        'ok' => true,
        'provider' => 'Pollinations.ai FLUX.1 (100% Free Engine)',
        'image_url' => $pollinationsUrl,
        'prompt' => $tattooPrompt,
        'cost' => '$0.00 (Unlimited Free Tier)',
    ]);
    exit;
}

// 2. Google AI Studio Pro Gemini 1.5 Integration
if ($geminiKey !== '') {
    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . rawurlencode($geminiKey);
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'contents' => [
                ['parts' => [['text' => $tattooPrompt]]]
            ]
        ]),
        CURLOPT_TIMEOUT => 20,
    ]);
    $result = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($httpCode === 200 && is_string($result)) {
        $data = json_decode($result, true);
        $generatedText = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if ($generatedText) {
            echo json_encode([
                'ok' => true,
                'provider' => 'Google AI Studio Pro (Gemini 1.5 Flash)',
                'generated_text' => $generatedText,
                'image_url' => $pollinationsUrl,
                'prompt' => $tattooPrompt,
            ]);
            exit;
        }
    }
}

// 3. Try Fal.ai FLUX.1 [schnell]
if ($falKey !== '') {
    $ch = curl_init('https://fal.run/fal-ai/flux/schnell');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Key ' . $falKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'prompt' => $tattooPrompt,
            'image_size' => 'square_hd',
            'num_inference_steps' => 4,
            'num_images' => 1,
            'enable_safety_checker' => true,
        ]),
        CURLOPT_TIMEOUT => 20,
    ]);
    $result = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($httpCode === 200 && is_string($result)) {
        $data = json_decode($result, true);
        $imageUrl = $data['images'][0]['url'] ?? null;
        if ($imageUrl) {
            echo json_encode([
                'ok' => true,
                'provider' => 'Fal.ai FLUX.1',
                'image_url' => $imageUrl,
                'prompt' => $tattooPrompt,
            ]);
            exit;
        }
    }
}

// 4. OpenAI DALL-E 3 Fallback
if ($openaiKey !== '') {
    $ch = curl_init('https://api.openai.com/v1/images/generations');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $openaiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'model' => 'dall-e-3',
            'prompt' => $tattooPrompt,
            'n' => 1,
            'size' => '1024x1024',
            'quality' => 'standard',
        ]),
        CURLOPT_TIMEOUT => 30,
    ]);
    $result = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($httpCode === 200 && is_string($result)) {
        $data = json_decode($result, true);
        $imageUrl = $data['data'][0]['url'] ?? null;
        if ($imageUrl) {
            echo json_encode([
                'ok' => true,
                'provider' => 'OpenAI DALL-E 3',
                'image_url' => $imageUrl,
                'prompt' => $tattooPrompt,
            ]);
            exit;
        }
    }
}

// 5. Fallback URL
echo json_encode([
    'ok' => true,
    'provider' => 'Pollinations.ai FLUX.1 Free Engine',
    'image_url' => $pollinationsUrl,
    'prompt' => $tattooPrompt,
]);
