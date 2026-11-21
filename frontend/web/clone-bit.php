<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

$accountRoot = rtrim((string)(getenv('BEYOND_ACCOUNT_ROOT') ?: dirname(__DIR__, 3)), '/');
$targetDir = $accountRoot . '/BIT';
$repositoryUrl = 'https://github.com/BeyondImaginationTechnology/BIT.git';

function clone_run(array $command, string $cwd): array
{
    $descriptors = [
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = proc_open($command, $descriptors, $pipes, $cwd);
    if (!is_resource($process)) {
        return ['', 1];
    }
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    return [trim((string)$stdout . "\n" . (string)$stderr), $exitCode];
}

$safeRoot = realpath($accountRoot);
if ($safeRoot === false || !is_dir($safeRoot)) {
    http_response_code(500);
    echo 'Invalid deployment account root.';
    exit;
}
$safeRoot = rtrim($safeRoot, DIRECTORY_SEPARATOR);
$targetDir = $safeRoot . DIRECTORY_SEPARATOR . 'BIT';

echo '<!doctype html><html><head><title>Deploy BIT Monorepo</title><style>body{background:#0b0813;color:#f1e8ff;font-family:monospace;padding:24px;}pre{background:#130e20;padding:18px;border-radius:12px;border:1px solid #3d2459;overflow:auto;line-height:1.5;}</style></head><body>';
echo '<h1>✦ BIT Monorepo Server Deployment ✦</h1>';

if (isset($_GET['fresh']) || !is_file($targetDir . '/.git/config')) {
    echo "<p>Preparing target directory <code>" . htmlspecialchars($targetDir) . "</code> for a fresh clone…</p>";
    if (is_dir($targetDir) && is_dir($targetDir . '/.git')) {
        [$wipeOutput, $wipeCode] = clone_run(['git', '-C', $targetDir, 'reset', '--hard', 'HEAD'], $safeRoot);
        if ($wipeCode !== 0) {
            echo htmlspecialchars($wipeOutput);
        }
    }
}

if (!is_dir($targetDir . '/.git')) {
    echo "<p>Cloning fresh <strong>BIT</strong> repository to <code>$targetDir</code>…</p>";
    [$commandOutput, $returnCode] = clone_run(['git', 'clone', '--branch', 'main', '--single-branch', $repositoryUrl, $targetDir], $safeRoot);
} else {
    echo "<p>Updating existing repository at <code>$targetDir</code>…</p>";
    [$commandOutput, $returnCode] = clone_run(['git', '-C', $targetDir, 'fetch', '--prune', 'origin', 'main'], $safeRoot);
    if ($returnCode === 0) {
        [$commandOutput, $returnCode] = clone_run(['git', '-C', $targetDir, 'reset', '--hard', 'origin/main'], $safeRoot);
    }
}

echo '<pre>';
echo htmlspecialchars($commandOutput);
echo "\n\nExit Code: " . $returnCode . "\n";
if ($returnCode === 0) {
    echo "✅ SUCCESS: BIT monorepo deployed at $targetDir\n";

    $wwwDir = $accountRoot . '/www';
    if (is_dir($wwwDir)) {
        if (is_dir($targetDir . '/frontend/web')) {
            echo "Copying frontend/web to $wwwDir...\n";
            [$syncOut, $syncCode] = clone_run(['cp', '-r', $targetDir . '/frontend/web/.', $wwwDir . '/'], $safeRoot);
            echo htmlspecialchars($syncOut) . "\nFrontend copy exit code: $syncCode\n";
        }
        if (is_dir($targetDir . '/backend/server')) {
            echo "Copying backend/server to $wwwDir/server...\n";
            [$syncServerOut, $serverCode] = clone_run(['cp', '-r', $targetDir . '/backend/server/.', $wwwDir . '/server/'], $safeRoot);
            echo htmlspecialchars($syncServerOut) . "\nBackend copy exit code: $serverCode\n";
        }
        if (is_dir($wwwDir . '/.git')) {
            echo "Updating www git repository...\n";
            [$gitWwwOut, $gitWwwCode] = clone_run(['git', '-C', $wwwDir, 'fetch', '--prune', 'origin', 'main'], $safeRoot);
            if ($gitWwwCode === 0) {
                [$gitWwwOut, $gitWwwCode] = clone_run(['git', '-C', $wwwDir, 'reset', '--hard', 'origin/main'], $safeRoot);
            }
            echo htmlspecialchars($gitWwwOut) . "\nGit www exit code: $gitWwwCode\n";
        }
    }

    if (is_file($targetDir . '/tools/deploy-production.sh')) {
        echo "Executing tools/deploy-production.sh...\n";
        [$deployOut, $deployCode] = clone_run(['bash', $targetDir . '/tools/deploy-production.sh'], $targetDir);
        echo htmlspecialchars($deployOut) . "\nDeploy script exit code: $deployCode\n";
    }
} else {
    echo "❌ ERROR: Check git permissions and repository access.\n";
}
echo '</pre></body></html>';
