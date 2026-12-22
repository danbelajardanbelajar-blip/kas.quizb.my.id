# Menjalankan KasWarga di http://localhost:8088 memakai SQLite (tanpa memasang MySQL).
$php = (Get-Command php -ErrorAction Stop).Source
$item = Get-Item $php
if ($item.Target) { $php = @($item.Target)[0] }
$ext = Join-Path (Split-Path $php) 'ext'
$opsi = @('-d', "extension_dir=$ext")
$ada = & $php -m
foreach ($e in 'curl', 'gd', 'mbstring', 'openssl', 'pdo_sqlite', 'zip', 'fileinfo') {
    if ($ada -notcontains $e) { $opsi += @('-d', "extension=$e") }
}
$ca = 'C:\Program Files\Git\mingw64\etc\ssl\certs\ca-bundle.crt'
if (Test-Path $ca) { $opsi += @('-d', "curl.cainfo=$ca") }
if (-not (Test-Path "$PSScriptRoot\.env")) {
    (Get-Content "$PSScriptRoot\.env.example") -replace '^DB_DRIVER=.*', 'DB_DRIVER=sqlite' | Set-Content "$PSScriptRoot\.env" -Encoding ascii
    Write-Host 'Berkas .env dibuat. Daftar akun di http://localhost:8088/login.php?daftar=1'
}
Write-Host 'Buka http://localhost:8088  (Ctrl+C untuk berhenti)'
& $php @opsi -S localhost:8088 -t $PSScriptRoot
