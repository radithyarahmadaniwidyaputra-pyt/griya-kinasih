$ErrorActionPreference = "Stop"
Set-Location "C:\xampp\htdocs\griya-kinasih"

$envFile = "C:\xampp\htdocs\griya-kinasih\.env"
$apiKey = ""
if (Test-Path $envFile) {
    $line = Get-Content $envFile | Where-Object { $_ -match "^OPENWA_API_KEY=" } | Select-Object -First 1
    if ($line) {
        $apiKey = ($line -split "=", 2)[1].Trim().Trim('"').Trim("'")
    }
}

Write-Host "Menjalankan OpenWA Watcher (balas otomatis verifikasi WA v5)..." -ForegroundColor Cyan
$watcherProc = Start-Process -FilePath "C:\xampp\php\php.exe" -ArgumentList "artisan", "whatsapp:watch" -WorkingDirectory "C:\xampp\htdocs\griya-kinasih" -WindowStyle Minimized -PassThru

Write-Host "Menjalankan OpenWA Server di http://localhost:8080 ..." -ForegroundColor Green
Write-Host "Jika diminta login ulang, scan QR Code yang muncul di terminal atau buka http://localhost:8080/dashboard/" -ForegroundColor Yellow

try {
    if ($apiKey -ne "") {
        npx --yes @open-wa/wa-automate --port 8080 --key "$apiKey" --webhook "http://localhost:8000/api/whatsapp/webhook" --use-chrome
    } else {
        npx --yes @open-wa/wa-automate --port 8080 --webhook "http://localhost:8000/api/whatsapp/webhook" --use-chrome
    }
} finally {
    if ($watcherProc -and !$watcherProc.HasExited) {
        Stop-Process -Id $watcherProc.Id -Force -ErrorAction SilentlyContinue
    }
}
