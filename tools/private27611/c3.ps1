$ErrorActionPreference='Stop'
$root=(Resolve-Path "$PSScriptRoot/../..").Path
Set-Location $root
if ($env:DOCKER_HOST -or $env:DOCKER_CONTEXT -or (docker context inspect desktop-linux --format '{{.Endpoints.docker.Host}}') -ne 'npipe:////./pipe/dockerDesktopLinuxEngine'){throw 'Local Docker only'}
$m=Get-ChildItem -LiteralPath $env:LOCALAPPDATA -Filter 'rs27610-*.sha256' | Where-Object {(Get-FileHash $_.FullName).Hash -eq '0fbc36ca43f475dba3f3a9bef6d32a010d7239971542845faec37bbe0fe5eff6'} | Select-Object -First 1
if(!$m){throw 'Missing original manifest'}
$img='sha256:e997c5c37898ade0a2389ffee5e9e6f295ffedc2a1dd78e138043524a374b851'
$archive=Join-Path $env:TEMP ('rs-c3-'+[guid]::NewGuid().ToString('N')+'.tar')
$paths=@('wp-includes','wp-admin','wp-settings.php','wp-load.php','wp-blog-header.php','index.php','wp-login.php','wp-content/mu-plugins/raspitajse-job-seo.php','tools/private27610/guard.php','tools/private27610/detail.php')
$paths+='coast.svg','home.css','raspitajse-home.php','screen.php' | ForEach-Object {"wp-content/plugins/raspitajse-home/$_"}
$paths+='Preview.php','Search.php','WordPressReader.php','jobs.css','raspitajse-job-search.php','view.php' | ForEach-Object {"wp-content/plugins/raspitajse-job-search/$_"}
try {
    git archive --format=tar "--output=$archive" fc1edfb54c24fb7240ef904d1fb888a2e8744614 -- $paths
    if($LASTEXITCODE){throw 'archive'}
    $argsC3=@('--context','desktop-linux','run','--rm','--network','none','--read-only','--pull','never','--cap-drop','ALL','--user','65534:65534','--security-opt','no-new-privileges','--tmpfs','/tmp:rw,noexec,nosuid,size=512m','-v',($archive+':/input.tar:ro'),'-v',($m.FullName+':/manifest:ro'),'-v',($PSScriptRoot+':/kit:ro'),$img)
    docker @argsC3 python3 -B /kit/test_c3.py
    if($LASTEXITCODE){throw 'C3 offline test failed'}
    $volume="rs-c3-"+[guid]::NewGuid().ToString('N')
    docker --context desktop-linux volume create --label "trial=$volume" $volume | Out-Null
    if($LASTEXITCODE){throw 'volume'}
    try {
        $persist=$argsC3[0..($argsC3.IndexOf('--tmpfs')-1)]+@('-v',($volume+':/tmp'))+$argsC3[($argsC3.IndexOf('--tmpfs')+2)..($argsC3.Count-1)]
        $out=docker @persist python3 -B /kit/restart.py start
        if($LASTEXITCODE){throw 'interruption'}
        $pin=($out | Where-Object {$_ -match '^TOKEN [0-9a-f]{64}$'}).Split(' ')[1]
        docker @persist python3 -B /kit/restart.py $pin
        if($LASTEXITCODE){throw 'recovery'}
        $bytes=[Convert]::FromHexString(($out | Where-Object {$_ -match '^ROWS [0-9a-f]+$'}).Substring(5))
        $sha=[Convert]::ToHexString([Security.Cryptography.SHA256]::HashData($bytes)).ToLowerInvariant()
        if($sha -cne (Get-Content "$PSScriptRoot/hosting.sha256").Split(' ')[0]){throw 'manifest'}
        $path=Join-Path $env:LOCALAPPDATA "rs27611-$sha.manifest"
        if(!(Test-Path -LiteralPath $path)){
            $stream=[IO.File]::Open($path,'CreateNew','Write','None')
            try {$stream.Write($bytes); $stream.Flush($true)} finally {$stream.Dispose()}
        }
        if((Get-FileHash -LiteralPath $path).Hash -ne $sha){throw 'existing manifest mismatch'}
        Write-Host "PASS local manifest $sha"
    } finally {
        $owner=docker --context desktop-linux volume inspect --format '{{.Labels.trial}}' $volume
        if($LASTEXITCODE -or $owner -cne $volume){throw 'volume identity'}
        docker --context desktop-linux volume rm $volume | Out-Null
        if($LASTEXITCODE){throw 'cleanup'}
    }
} finally {
    if(Test-Path -LiteralPath $archive){Remove-Item -LiteralPath $archive}
}
