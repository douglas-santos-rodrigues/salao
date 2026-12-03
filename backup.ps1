$ErrorActionPreference = 'Stop'
$env:Path = "C:\tools\php85;$env:Path"
$php = 'C:\tools\php85\php.exe'
$version = & $php --version
if ($version[0] -notmatch 'PHP 8\.5\.') { throw 'Use PHP 8.5.' }
$pgBin = 'C:\Program Files\PostgreSQL\16\bin'
$root = $PSScriptRoot
$destination = Join-Path $root ('backups\' + (Get-Date -Format 'yyyy-MM-dd_HH-mm-ss'))
New-Item -ItemType Directory -Path $destination | Out-Null
& $php (Join-Path $root 'scripts\backup-db.php') (Join-Path $pgBin 'pg_dump.exe') (Join-Path $destination 'banco.dump')
if ($LASTEXITCODE -ne 0) { throw 'Falha no backup do banco. A cópia não está completa.' }
& (Join-Path $pgBin 'pg_restore.exe') --list (Join-Path $destination 'banco.dump') | Set-Content -Encoding utf8 (Join-Path $destination 'conteudo-banco.txt')
if ($LASTEXITCODE -ne 0) { throw 'Falha na conferência do dump.' }
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
$archive = [System.IO.Compression.ZipFile]::Open((Join-Path $destination 'aplicacao.zip'), 'Create')
$manifest = [System.Collections.Generic.List[object]]::new()
function Add-BackupDirectory([string] $directory) {
    foreach ($item in Get-ChildItem -LiteralPath $directory -Force) {
        $relative = $item.FullName.Substring($root.Length + 1).Replace('\','/')
        if ($item.Attributes -band [System.IO.FileAttributes]::ReparsePoint) { continue }
        if ($item.PSIsContainer) {
            if ($item.Name -in @('backups','.local-tools','vendor','node_modules','.git','.expo','logs') -or $relative -in @('backend/storage/framework','backend/bootstrap/cache')) { continue }
            Add-BackupDirectory $item.FullName
        } else {
            [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive,$item.FullName,$relative,[System.IO.Compression.CompressionLevel]::Optimal) | Out-Null
            $manifest.Add([pscustomobject]@{arquivo=$relative;sha256=(Get-FileHash -LiteralPath $item.FullName -Algorithm SHA256).Hash})
        }
    }
}
try { Add-BackupDirectory $root } finally { $archive.Dispose() }
$verified = [System.IO.Compression.ZipFile]::OpenRead((Join-Path $destination 'aplicacao.zip'))
try {
    foreach ($entry in $verified.Entries) {
        $stream = $entry.Open()
        $hasher = [System.Security.Cryptography.SHA256]::Create()
        try { $hash = [BitConverter]::ToString($hasher.ComputeHash($stream)).Replace('-','') } finally { $stream.Dispose();$hasher.Dispose() }
        $expected = $manifest | Where-Object arquivo -EQ $entry.FullName | Select-Object -First 1
        if ($hash -ne $expected.sha256) { throw "Hash divergente: $($entry.FullName)" }
    }
    if ($verified.Entries.Count -ne $manifest.Count) { throw 'Contagem de arquivos divergente.' }
} finally { $verified.Dispose() }
Copy-Item -LiteralPath (Join-Path $root 'scripts\RESTAURAR.md') -Destination $destination
[pscustomobject]@{criado=(Get-Date).ToString('o');php=$version[0];postgres=(& (Join-Path $pgBin 'pg_dump.exe') --version);arquivos=$manifest;dumpSha256=(Get-FileHash (Join-Path $destination 'banco.dump')).Hash;zipSha256=(Get-FileHash (Join-Path $destination 'aplicacao.zip')).Hash;verificacao='ZIP e hashes conferidos; pg_restore --list aprovado. Restauração não executada.'} | ConvertTo-Json -Depth 5 | Set-Content -Encoding utf8 (Join-Path $destination 'manifesto.json')
Write-Host "Backup conferido: $destination"
