@echo off
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0tools\deploy-ssh.ps1" %*
