param(
    [string]$TaskName = 'php-fpm-watchdog',
    [string]$ScriptPath = "$PSScriptRoot\php-cgi-watchdog.ps1"
)

$scriptFullPath = [System.IO.Path]::GetFullPath($ScriptPath)

if (-not (Test-Path -LiteralPath $scriptFullPath -PathType Leaf)) {
    throw "Watchdog script not found: $scriptFullPath"
}

$action = New-ScheduledTaskAction `
    -Execute 'powershell.exe' `
    -Argument "-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File `"$scriptFullPath`""

$trigger = New-ScheduledTaskTrigger -AtStartup
$settings = New-ScheduledTaskSettingsSet `
    -AllowStartIfOnBatteries `
    -DontStopIfGoingOnBatteries `
    -StartWhenAvailable `
    -ExecutionTimeLimit ([TimeSpan]::Zero) `
    -RestartCount 3 `
    -RestartInterval (New-TimeSpan -Minutes 1)

$principal = New-ScheduledTaskPrincipal `
    -UserId 'SYSTEM' `
    -LogonType ServiceAccount `
    -RunLevel Highest

Register-ScheduledTask `
    -TaskName $TaskName `
    -Action $action `
    -Trigger $trigger `
    -Settings $settings `
    -Principal $principal `
    -ErrorAction Stop `
    -Force | Out-Null

Write-Host "Scheduled task created: $TaskName"
Write-Host "Watchdog: $scriptFullPath"
Write-Host "Check interval: 10 seconds"
