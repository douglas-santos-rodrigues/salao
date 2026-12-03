param(
    [switch] $SemAppMobile,
    [switch] $SemFila,
    [switch] $ReiniciarBackend,
    [switch] $SemDadosDemo
)

$ErrorActionPreference = 'Stop'
$raiz = $PSScriptRoot
$backend = Join-Path $raiz 'backend'
$app = Join-Path $raiz 'app-mobile'
$php = 'C:\tools\php85\php.exe'
$logDir = Join-Path $backend 'storage\logs\local'
$expoPort = 8081

function Test-PortaEmUso([int] $Porta) {
    $cliente = [System.Net.Sockets.TcpClient]::new()
    try {
        $conexao = $cliente.ConnectAsync('127.0.0.1', $Porta)
        if (-not $conexao.Wait(1000)) { return $false }
        return $cliente.Connected
    } catch { return $false } finally { $cliente.Dispose() }
}

function Start-Detached([string] $FilePath, [string[]] $ArgumentList, [string] $WorkingDirectory, [string] $LogName) {
    $outLog = Join-Path $logDir "$LogName.out.log"
    $errLog = Join-Path $logDir "$LogName.err.log"
    return Start-Process -FilePath $FilePath -ArgumentList $ArgumentList -WorkingDirectory $WorkingDirectory -WindowStyle Hidden -RedirectStandardOutput $outLog -RedirectStandardError $errLog -PassThru
}

if (-not (Test-Path -LiteralPath $php)) {
    throw 'PHP 8.5 não encontrado em C:\tools\php85\php.exe.'
}

$env:Path = "C:\tools\php85;$env:Path"
$versaoPhp = (& $php --version | Select-Object -First 1)
if ($versaoPhp -notmatch 'PHP 8\.5\.') {
    throw "O inicializador exige PHP 8.5. Versão encontrada: $versaoPhp"
}

$versaoNode = (& node --version).Trim()
if ($LASTEXITCODE -ne 0 -or $versaoNode -notmatch '^v(?<major>\d+)\.(?<minor>\d+)\.(?<patch>\d+)$') {
    throw 'Node.js não está instalado ou sua versão não pôde ser identificada.'
}
$node = [version]::new([int]$Matches.major, [int]$Matches.minor, [int]$Matches.patch)
if ($node -lt [version]::new(20, 19, 4)) {
    throw "O app exige Node.js 20.19.4 ou superior. Versão encontrada: $versaoNode"
}

$envBackend = Join-Path $backend '.env'
if (-not (Test-Path -LiteralPath $envBackend)) {
    Copy-Item -LiteralPath (Join-Path $backend '.env.example') -Destination $envBackend
    Write-Host 'Criei backend\.env a partir do arquivo de exemplo. Confira os dados do PostgreSQL se a migração falhar.'
}

if (-not (Test-Path -LiteralPath (Join-Path $backend 'vendor\autoload.php'))) {
    Write-Host 'Instalando dependências PHP...'
    Push-Location $backend
    try {
        composer install
        if ($LASTEXITCODE -ne 0) { throw 'A instalação das dependências PHP falhou.' }
    }
    finally {
        Pop-Location
    }
}

if (-not (Test-Path -LiteralPath (Join-Path $app 'node_modules\expo\package.json'))) {
    Write-Host 'Instalando dependências do app...'
    Push-Location $app
    try {
        npm.cmd ci
        if ($LASTEXITCODE -ne 0) { throw 'A instalação das dependências do app falhou.' }
    }
    finally {
        Pop-Location
    }
}

New-Item -ItemType Directory -Path $logDir -Force | Out-Null
Push-Location $backend
try {
    $appKey = (Select-String -LiteralPath $envBackend -Pattern '^APP_KEY=(.*)$').Matches.Groups[1].Value
    if ([string]::IsNullOrWhiteSpace($appKey)) {
        & $php artisan key:generate --force
        if ($LASTEXITCODE -ne 0) { throw 'Não foi possível gerar a chave local da aplicação.' }
    }

    Write-Host 'Aplicando as migrations...'
    & $php artisan migrate --force
    if ($LASTEXITCODE -ne 0) {
        throw 'A migração falhou. Confira backend\.env e confirme que o PostgreSQL está em execução.'
    }

    if (-not $SemDadosDemo) {
        Write-Host 'Preparando os dados de demonstração...'
        & $php artisan barbearia:demo
        if ($LASTEXITCODE -ne 0) { throw 'Não foi possível preparar os dados de demonstração.' }
    }
}
finally {
    Pop-Location
}

if ($ReiniciarBackend -and (Test-PortaEmUso 8000)) {
    $pidArquivo = Join-Path $logDir 'backend.pid'
    if (-not (Test-Path -LiteralPath $pidArquivo)) { throw 'O servidor da porta 8000 não foi identificado pelo inicializador. Encerre-o antes de continuar.' }
    $pidBackend = [int](Get-Content -LiteralPath $pidArquivo)
    $processoBackend = Get-Process -Id $pidBackend -ErrorAction Stop
    if ($processoBackend.Path -ne $php) { throw 'O processo registrado não corresponde ao PHP esperado. O reinício foi interrompido.' }
    & taskkill /PID $pidBackend /T /F
    if ($LASTEXITCODE -ne 0) { throw 'O Windows bloqueou o encerramento do backend. Encerre o servidor PHP antigo e execute novamente.' }
    for ($espera = 0; $espera -lt 20 -and (Test-PortaEmUso 8000); $espera++) { Start-Sleep -Milliseconds 200 }
    if (Test-PortaEmUso 8000) { throw 'A porta 8000 continua ocupada. O novo servidor não foi iniciado.' }
}
if (-not (Test-PortaEmUso 8000)) {
    $iniLocal = '"' + (Join-Path $raiz 'php.ini') + '"'
    $routerLocal = '"' + (Join-Path $backend 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php') + '"'
    $apiProcess = Start-Detached $php @('-c', $iniLocal, '-S', '127.0.0.1:8000', $routerLocal) (Join-Path $backend 'public') 'backend'
    $apiProcess.Id | Set-Content -LiteralPath (Join-Path $logDir 'backend.pid')
    $pronto = $false
    for ($tentativa = 0; $tentativa -lt 30; $tentativa++) {
        try {
            $health = Invoke-RestMethod -Uri 'http://127.0.0.1:8000/api/v1/health' -TimeoutSec 2
            if ($health.status -eq 'ok') { $pronto = $true; break }
        }
        catch {
            Start-Sleep -Milliseconds 500
        }
    }
    if (-not $pronto) {
        throw "A API não iniciou. Consulte $logDir\backend.err.log"
    }
}
else {
    $health = Invoke-RestMethod -Uri 'http://127.0.0.1:8000/api/v1/health' -TimeoutSec 3
    if ($health.status -ne 'ok') { throw 'A porta 8000 está ocupada por um serviço que não é a API Barbearia.' }
}

if (-not $SemFila) {
    $filaPidPath = Join-Path $logDir 'fila.pid'
    $filaEmExecucao = $false
    if (Test-Path -LiteralPath $filaPidPath) {
        $filaPid = 0
        if ([int]::TryParse((Get-Content -LiteralPath $filaPidPath -Raw), [ref]$filaPid)) {
            $processoFila = Get-Process -Id $filaPid -ErrorAction SilentlyContinue
            $filaEmExecucao = $null -ne $processoFila -and $processoFila.Path -eq $php
        }
    }
    if (-not $filaEmExecucao) {
        $filaProcess = Start-Detached $php @('artisan', 'queue:work', 'database', '--sleep=1', '--tries=1') $backend 'fila'
        $filaProcess.Id | Set-Content -LiteralPath $filaPidPath
    }
}

$adb = $null
if (-not $SemAppMobile) {
    if (-not (Test-PortaEmUso $expoPort)) {
        $expoProcess = Start-Detached (Join-Path $env:SystemRoot 'System32\cmd.exe') @('/d', '/c', 'npm.cmd start -- --localhost --port 8081') $app 'expo'
        $expoProcess.Id | Set-Content -LiteralPath (Join-Path $logDir 'expo.pid')
        $expoPronto = $false
        for ($tentativa = 0; $tentativa -lt 40; $tentativa++) {
            if (Test-PortaEmUso $expoPort) { $expoPronto = $true; break }
            Start-Sleep -Milliseconds 500
        }
        if (-not $expoPronto) { throw "O Expo não iniciou. Consulte $logDir\expo.err.log" }
    }

    $adb = Get-Command adb -ErrorAction SilentlyContinue
    if ($adb) {
        $dispositivos = & $adb.Source devices
        $online = $dispositivos | Where-Object { $_ -match '^emulator-\d+\s+device$' }
        foreach ($dispositivo in $online) {
            $id = ($dispositivo -split '\s+')[0]
            & $adb.Source -s $id reverse tcp:8081 tcp:8081 | Out-Null
            & $adb.Source -s $id shell am start -a android.intent.action.VIEW -d 'exp://127.0.0.1:8081' host.exp.exponent | Out-Null
        }
    }
}

Write-Host ''
Write-Host 'Barbearia inicializada.'
Write-Host 'Painel: http://127.0.0.1:8000'
if (-not $SemAppMobile) {
    Write-Host 'App móvel: Expo em http://127.0.0.1:8081'
    if (-not $adb) { Write-Host 'Para abrir no emulador, instale o Android Platform Tools e o Expo Go.' }
}
if (-not $SemFila) { Write-Host 'Fila de e-mails: ativa.' }
Write-Host "Logs: $logDir"
