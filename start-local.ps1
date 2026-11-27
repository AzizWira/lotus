$ErrorActionPreference = 'Stop'
$encoerPath = $PSScriptRoot
$phpBinary = (Get-Command php).Source
$opensslConfig = Join-Path (Split-Path $phpBinary) 'extras/ssl/openssl.cnf'
if (Test-Path -LiteralPath $opensslConfig) { $env:OPENSSL_CONF = $opensslConfig }
foreach ($entry in @(
    @{ Arguments = @('artisan','serve','--host=127.0.0.1','--port=8017'); Log = 'server' },
    @{ Arguments = @('artisan','queue:work','--sleep=2','--tries=3'); Log = 'queue' },
    @{ Arguments = @('artisan','schedule:work'); Log = 'schedule' }
)) {
    Start-Process -FilePath $phpBinary -ArgumentList $entry.Arguments -WorkingDirectory $encoerPath -WindowStyle Hidden -RedirectStandardOutput (Join-Path $encoerPath "storage/logs/local-$($entry.Log).log") -RedirectStandardError (Join-Path $encoerPath "storage/logs/local-$($entry.Log)-error.log")
}
Write-Host 'ENCOER.ID: http://127.0.0.1:8017. Jangan jalankan dua worker/server yang sama.'
