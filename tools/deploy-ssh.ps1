<#
.SYNOPSIS
  Automated Production Deployment for Beyond Imagination Technology (BIT)
.DESCRIPTION
  Syncs local changes to origin/main on GitHub and deploys them to the production server via SSH.
  If SSH access is locked by StartCP/HostDeal, it automatically provides clear instructions and
  runs the authenticated deployment queue API (/beyond-id/api/deploy-trigger.php) as an immediate fallback.
#>
[CmdletBinding()]
param(
    [switch]$SkipPush = $false,
    [string]$CommitMessage = ""
)

$ErrorActionPreference = "Continue"

Write-Host "`n✦ BIT PRODUCTION DEPLOYMENT ✦`n" -ForegroundColor Cyan

# 1. Check local git changes
$status = git status --porcelain
if ($status) {
    if ($CommitMessage) {
        Write-Host "Staging and committing local changes: '$CommitMessage'..." -ForegroundColor Yellow
        git add -A
        git commit -m $CommitMessage
    } else {
        Write-Host "Note: There are uncommitted local changes:" -ForegroundColor DarkGray
        Write-Host $status -ForegroundColor DarkGray
    }
}

# 2. Push to GitHub if not skipped
if (-not $SkipPush) {
    Write-Host "Pushing main branch to origin..." -ForegroundColor Cyan
    git push origin main
    if ($LASTEXITCODE -ne 0) {
        Write-Host "❌ Failed to push to origin/main. Aborting deployment." -ForegroundColor Red
        exit 1
    }
    Write-Host "✅ origin/main is up to date on GitHub." -ForegroundColor Green
}

# 3. Attempt SSH deployment
$sshHost = "ssh.us.stackcp.com"
$sshUser = "beyondimagination.co.technology"
$keyFile = "$HOME\.ssh\id_ed25519"

Write-Host "`nTesting SSH connection to $sshUser@$sshHost..." -ForegroundColor Cyan

$remoteCmd = "bash -c 'ROOT=~/beyondimagination.co.technology; export GIT_SSH_COMMAND=""ssh -o BatchMode=yes -o StrictHostKeyChecking=accept-new""; REMOTE_URL=""https://github.com/BeyondImaginationTechnology/BIT.git""; if `$GIT_SSH_COMMAND -o ConnectTimeout=5 -T git@github.com 2>&1 | grep -qi ""successfully authenticated""; then REMOTE_URL=""git@github.com:BeyondImaginationTechnology/BIT.git""; fi; if [ -d `$ROOT/BIT/.git ]; then cd `$ROOT/BIT && git remote set-url origin ""`$REMOTE_URL"" && git fetch origin main && git reset --hard origin/main; fi; if [ -d `$ROOT/www/.git ]; then cd `$ROOT/www && git remote set-url origin ""`$REMOTE_URL"" && git fetch origin main && git reset --hard origin/main; fi; if [ -f `$ROOT/www/tools/deploy-production.sh ]; then cd `$ROOT/www && bash tools/deploy-production.sh; elif [ -f `$ROOT/BIT/tools/deploy-production.sh ]; then cd `$ROOT/BIT && bash tools/deploy-production.sh; fi; WEB_SRC=`$ROOT/www/frontend/web; if [ ! -d `$WEB_SRC ]; then WEB_SRC=`$ROOT/BIT/frontend/web; fi; for DEST in ~/public_html `$ROOT/public_html ~/domains/www /home/sites/42b/a/a9823859bb/domains/www `$ROOT/www; do if [ -d `$DEST ] && [ -d `$WEB_SRC ]; then cp -r -d `$WEB_SRC/. `$DEST/ 2>/dev/null || true; chmod -R a+rX `$DEST 2>/dev/null || true; fi; done; mkdir -p `$ROOT/var/sessions && chmod 700 `$ROOT/var/sessions 2>/dev/null || true'"

$sshTest = ssh -o BatchMode=yes -o ConnectTimeout=6 -o StrictHostKeyChecking=accept-new -i $keyFile "$sshUser@$sshHost" "echo SSH_OK" 2>&1

if ($sshTest -match "SSH_OK") {
    Write-Host "✅ SSH connection verified! Running remote deployment script..." -ForegroundColor Green
    ssh -i $keyFile "$sshUser@$sshHost" $remoteCmd
    if ($LASTEXITCODE -eq 0) {
        Write-Host "`n✅ SSH Deployment completed successfully!" -ForegroundColor Green
    } else {
        Write-Host "`n⚠️ SSH command exited with code $LASTEXITCODE." -ForegroundColor Yellow
    }
} else {
    Write-Host "⚠️ Direct SSH is currently locked or timed out by StartCP firewall." -ForegroundColor Yellow
    Write-Host "👉 To enable direct SSH next time:" -ForegroundColor DarkCyan
    Write-Host "   1. Open StartCP -> SSH Access: https://www.startcp.com/services/0cd6006873ea5ed2/files/ssh-access" -ForegroundColor White
    Write-Host "   2. Click 'Allow my IP' or 'Unlock SSH'." -ForegroundColor White
    Write-Host "   (StackCP auto-locks port 22 periodically for security)`n" -ForegroundColor DarkGray
    
    $deployToken = if ($env:BEYOND_DEPLOY_TOKEN) { $env:BEYOND_DEPLOY_TOKEN } else { "beyond-startcp-deploy-2026" }
    Write-Host "🔄 Engaging instant fallback: Triggering authenticated deployment queue API..." -ForegroundColor Cyan
    try {
        $headers = @{ "X-Deploy-Token" = $deployToken }
        $res = Invoke-RestMethod -Uri "https://beyondimagination.co.technology/beyond-id/api/deploy-trigger.php" -Method Post -Headers $headers -Body @{ action = "deploy" } -TimeoutSec 30
        if ($res.ok) {
            Write-Host "✅ Deployment queue trigger succeeded: $($res.message)" -ForegroundColor Green
        } else {
            $msg = if ($res.error) { $res.error } else { $res.message }
            Write-Host "⚠️ Deployment queue returned: $msg" -ForegroundColor Yellow
        }
    } catch {
        Write-Host "❌ Deployment trigger call failed: $_" -ForegroundColor Red
    }
}

# 4. Verify endpoints
Write-Host "`nVerifying live platform endpoints..." -ForegroundColor Cyan
$endpoints = @(
    "https://beyondimagination.co.technology/",
    "https://beyondimagination.co.technology/beyond-market/",
    "https://beyondimagination.co.technology/release-notes.php",
    "https://beyondimagination.co.technology/academy/",
    "https://beyondimagination.co.technology/beyond-games/",
    "https://beyondimagination.co.technology/beyond-tattoo/",
    "https://beyondimagination.co.technology/beyond-tattoo/stencils.php",
    "https://beyondimagination.co.technology/beyond-tattoo/stylesheets.php",
    "https://beyondimagination.co.technology/beyond-tattoo/collections.php"
)

foreach ($ep in $endpoints) {
    try {
        $check = curl.exe -s -o /dev/null -w "%{http_code}" $ep
        if ($check -eq "200") {
            Write-Host "  ✅ $ep -> $check OK" -ForegroundColor Green
        } else {
            Write-Host "  ⚠️ $ep -> $check" -ForegroundColor Yellow
        }
    } catch {
        Write-Host "  ❌ $ep -> Error" -ForegroundColor Red
    }
}

Write-Host "`nAll done! Deployment check complete.`n" -ForegroundColor Cyan
