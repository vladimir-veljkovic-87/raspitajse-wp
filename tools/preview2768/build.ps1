$ErrorActionPreference='Stop'
$root=(Resolve-Path "$PSScriptRoot/../..").Path
Set-Location $root
if ($env:DOCKER_HOST -or $env:DOCKER_CONTEXT -or (docker context show) -ne 'desktop-linux' -or (docker context inspect --format '{{.Endpoints.docker.Host}}') -ne 'npipe:////./pipe/dockerDesktopLinuxEngine'){throw 'Local Docker Desktop only'}
$img='sha256:e997c5c37898ade0a2389ffee5e9e6f295ffedc2a1dd78e138043524a374b851'
$dir=New-Item -ItemType Directory (Join-Path $env:LOCALAPPDATA ('rs-preview-'+[guid]::NewGuid().ToString('N')))
$archive=Join-Path $dir.FullName core.tar
git archive --format=tar "--output=$archive" 4c2b218967ce89dbb45ab84d337511e23784aae7 wp-includes wp-admin wp-settings.php wp-load.php wp-blog-header.php index.php
if($LASTEXITCODE){throw 'core'}
$id=docker create --pull never --network none --memory 2g --cpus 2 -v "$archive`:/core.tar:ro" -v "$PSScriptRoot`:/kit:ro" -v "$root/tools/local2763/db.sh:/db.sh:ro" -v "$root/tools/jobs2766:/tests:ro" -v "$root/wp-content/plugins/raspitajse-home:/home-module:ro" -v "$root/wp-content/plugins/raspitajse-job-search:/jobs-module:ro" -v "$root/wp-content/mu-plugins/raspitajse-job-seo.php:/seo.php:ro" $img bash /kit/run.sh
if($LASTEXITCODE){throw 'container'}
try {
 docker start -a $id
 if($LASTEXITCODE -or (docker inspect -f '{{.State.ExitCode}}' $id) -ne '0'){throw 'isolated build'}
 docker cp "$id`:/out" $dir.FullName
 if($LASTEXITCODE){throw 'output'}
 docker cp "$id`:/tmp/SHA256SUMS" $dir.FullName
 if($LASTEXITCODE){throw 'manifest'}
 Write-Host $dir.Name
} finally {
 docker rm $id | Out-Null
 Remove-Item -LiteralPath $archive
}
