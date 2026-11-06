# StartCP 1-Click Deployer iOS App

A native SwiftUI iOS application for 1-click StartCP production deployments with live terminal output, commit status, and haptic feedback.

## Features
- **1-Click Big Deploy Button**: Instant trigger with heavy haptic feedback.
- **Live Terminal Log**: Real-time console `stdout` / `stderr` feed.
- **Status Monitoring**: Auto-polls `deploy-trigger.php` for commit hashes, branch, and timestamp.
- **Secure Token Auth**: Configurable server endpoint and `X-Deploy-Token` header.

## Server Endpoint
```text
https://beyondimagination.co.technology/beyond-id/api/deploy-trigger.php
```

## Default Token
```text
beyond-startcp-deploy-2026
```
