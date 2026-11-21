<?php
declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

echo "✦ BIT EMERGENCY RESTORE ✦\n\n";

$accountRoot = rtrim((string)(getenv('BEYOND_ACCOUNT_ROOT') ?: dirname(__DIR__, 3)), '/');
$targetDir = $accountRoot . '/BIT';
$repositoryUrl = 'https://github.com/BeyondImaginationTechnology/BIT.git';

function restore_run(array $command, string $cwd): array
{
    $process = proc_open($command, [
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes, $cwd);
    if (!is_resource($process)) return ['', 1];
    $output = (string)stream_get_contents($pipes[1]) . (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [trim($output), proc_close($process)];
}

echo "1. Preparing BIT directory...\n";
if (!is_dir($accountRoot)) {
    echo "❌ Invalid account root: $accountRoot\n";
    exit;
}
[$output, $code] = restore_run(['git', '-C', $targetDir, 'fetch', '--prune', 'origin', 'main'], $accountRoot);
if (!is_dir($targetDir . '/.git')) {
    [$output, $code] = restore_run(['git', 'clone', '--branch', 'main', '--single-branch', $repositoryUrl, $targetDir], $accountRoot);
} elseif ($code === 0) {
    [$output, $code] = restore_run(['git', '-C', $targetDir, 'reset', '--hard', 'origin/main'], $accountRoot);
}
echo $output . "\nExit Code: $code\n\n";

if ($code === 0 && is_file($targetDir . '/tools/deploy-production.sh')) {
    echo "2. Running deploy-production.sh...\n";
    [$output, $code] = restore_run(['bash', $targetDir . '/tools/deploy-production.sh'], $targetDir);
    echo $output . "\n\n✅ RESTORE COMPLETE!\n";
} elseif ($code !== 0) {
    echo "❌ Git restore failed. Check output above.\n";
}
