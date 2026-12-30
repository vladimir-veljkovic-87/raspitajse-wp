$ErrorActionPreference='Stop'
$root=(Resolve-Path "$PSScriptRoot/../..").Path
Set-Location $root
if ($env:DOCKER_HOST -or $env:DOCKER_CONTEXT -or (docker context show) -ne 'desktop-linux' -or (docker context inspect --format '{{.Endpoints.docker.Host}}') -ne 'npipe:////./pipe/dockerDesktopLinuxEngine'){throw 'Local Docker only'}
$img='sha256:e997c5c37898ade0a2389ffee5e9e6f295ffedc2a1dd78e138043524a374b851'
$archive=Join-Path $env:TEMP ('rs27610-'+[guid]::NewGuid().ToString('N')+'.tar')
git archive --format=tar "--output=$archive" 7cb856c71ec6a49b0528b2310ed9ba81db6129e4 wp-includes wp-admin wp-settings.php wp-load.php wp-blog-header.php index.php wp-login.php wp-content/plugins/raspitajse-home wp-content/plugins/raspitajse-job-search wp-content/mu-plugins/raspitajse-job-seo.php
if($LASTEXITCODE){throw 'core'}
$id=docker create --pull never --network none --memory 2g --cpus 2 -v "$archive`:/core.tar:ro" -v "$PSScriptRoot`:/kit:ro" -v "$root/tools/local2763/db.sh:/db.sh:ro" -v "$root/tools/demo2764/data.php:/demo-data.php:ro" $img bash /kit/run.sh
if($LASTEXITCODE){throw 'container'}
try {
 docker start $id | Out-Null
 for($i=0;$i -lt 60;$i++){
   Start-Sleep 1
   if((docker inspect -f '{{.State.Running}}' $id) -ne 'true'){docker logs $id; throw 'startup'}
   docker exec $id test -f /private/ready
   if(!$LASTEXITCODE){break}
 }
 if($i -eq 60){throw 'timeout'}
 docker logs $id
 $manifest=Join-Path $env:LOCALAPPDATA ("rs27610-"+[guid]::NewGuid().ToString('N')+".sha256")
 docker cp "$id`:/private/manifest" $manifest
 if($LASTEXITCODE){throw 'manifest'}
 Write-Host (Split-Path $manifest -Leaf)
 node tools/private27610/browser.cjs $id
 if($LASTEXITCODE){throw 'browser'}
} finally {
 docker rm -f $id | Out-Null
 Remove-Item -LiteralPath $archive
}
