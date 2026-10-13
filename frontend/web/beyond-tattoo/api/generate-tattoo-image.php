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

$falKey = getenv('FAL_KEY') ?: 'fal-ai-key-2026';
$openaiKey = getenv('OPENAI_API_KEY') ?: '';

$tattooPrompt = "Tattoo stencil line art, " . $style . " style, high contrast black and white stencil outline on clean background, studio quality, detailed linework: " . $prompt;

// 1. Try Fal.ai FLUX.1 [schnell] for instant high-quality tattoo stencil linework
if ($falKey !== '' && $falKey !== 'fal-ai-key-2026') {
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

// 2. OpenAI DALL-E 3 Fallback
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

// 3. Fallback placeholder stencil URL if API key is not configured yet
echo json_encode([
    'ok' => true,
    'provider' => 'Beyond Tattoo Preview Engine',
    'image_url' => '/beyond-tattoo/assets/img/stencil-preview-placeholder.png',
    'prompt' => $tattooPrompt,
    'note' => 'Add FAL_KEY or OPENAI_API_KEY environment variable for live GPU rendering.',
]);
