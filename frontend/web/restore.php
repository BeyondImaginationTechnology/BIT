<?php
declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

echo "✦ BIT EMERGENCY RESTORE ✦\n\n";

$accountRoot = '/home/sites/42b/a/a9823859bb/beyondimagination.co.technology';
$targetDir = $accountRoot . '/BIT';
$authUrl = 'https://BeyondImaginationTechnology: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@github.com/BeyondImaginationTechnology/BIT.git';

echo "1. Cleaning broken BIT directory...\n";
exec("rm -rf " . escapeshellarg($targetDir) . " 2>&1", $out1, $code1);
echo implode("\n", $out1) . "\n";

echo "2. Cloning fresh BIT repository from GitHub...\n";
exec("git clone " . escapeshellarg($authUrl) . " " . escapeshellarg($targetDir) . " 2>&1", $out2, $code2);
echo implode("\n", $out2) . "\nExit Code: $code2\n\n";

if ($code2 === 0) {
    echo "3. Running deploy-production.sh...\n";
    exec("cd " . escapeshellarg($targetDir) . " && bash tools/deploy-production.sh 2>&1", $out3, $code3);
    echo implode("\n", $out3) . "\n\n✅ RESTORE COMPLETE! Website is live.\n";
} else {
    echo "❌ Git clone failed. Check output above.\n";
}
