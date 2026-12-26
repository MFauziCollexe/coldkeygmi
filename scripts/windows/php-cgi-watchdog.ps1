$PhpCgiPath = 'C:\xampp\php\php-cgi.exe'
$BindAddress = '127.0.0.1:9000'
$IntervalSeconds = 10
$LogPath = 'C:\xampp\htdocs\coldkeygmi\storage\logs\php-cgi-watchdog.log'

$logDirectory = Split-Path -Parent $LogPath
if (-not (Test-Path -LiteralPath $logDirectory)) {
    New-Item -ItemType Directory -Path $logDirectory -Force | Out-Null
}

function Write-WatchdogLog {
    param([string]$Message)

    $timestamp = Get-Date -Format 'yyyy-MM-dd HH:mm:ss'
    Add-Content -LiteralPath $LogPath -Value "[$timestamp] $Message"
}

if (-not (Test-Path -LiteralPath $PhpCgiPath -PathType Leaf)) {
    Write-WatchdogLog "PHP-CGI executable not found: $PhpCgiPath"
    exit 1
}

while ($true) {
    $running = Get-CimInstance Win32_Process |
        Where-Object {
            $_.Name -ieq 'php-cgi.exe' -and
            $_.CommandLine -match [regex]::Escape($BindAddress)
        }

    if (-not $running) {
        try {
            Start-Process `
                -FilePath $PhpCgiPath `
                -ArgumentList @('-b', $BindAddress) `
                -WindowStyle Hidden `
                -ErrorAction Stop | Out-Null

            Write-WatchdogLog "Started PHP-CGI on $BindAddress."
        } catch {
            Write-WatchdogLog "Failed to start PHP-CGI: $($_.Exception.Message)"
        }
    }

    Start-Sleep -Seconds $IntervalSeconds
}
