param(
    [string]$TaskName = 'ColdKeyGMI Dashboard Approval Sync',
    [string]$RunnerPath = "$PSScriptRoot\run-approval-sync-hidden.vbs"
)

$runnerFullPath = [System.IO.Path]::GetFullPath($RunnerPath)

if (-not (Test-Path -LiteralPath $runnerFullPath)) {
    throw "Runner script not found: $runnerFullPath"
}

schtasks.exe /Query /TN $TaskName 2>$null | Out-Null
if ($LASTEXITCODE -eq 0) {
    throw "Scheduled task already exists: $TaskName. Refusing to overwrite it."
}

$startTime = (Get-Date).AddMinutes(1).ToString('HH:mm')
$taskCommand = '"' + $runnerFullPath + '"'

schtasks.exe /Create `
    /SC MINUTE `
    /MO 1 `
    /TN $TaskName `
    /TR $taskCommand `
    /ST $startTime

if ($LASTEXITCODE -ne 0) {
    throw "Failed to create scheduled task [$TaskName]. Run PowerShell as Administrator if Windows blocks task creation."
}

Write-Host "Dedicated Approval sync task created: $TaskName"
Write-Host "Runner: $runnerFullPath"
