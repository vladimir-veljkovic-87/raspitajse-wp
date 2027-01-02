$ErrorActionPreference='Stop'
$root=(Resolve-Path "$PSScriptRoot/../..").Path
Set-Location $root
if ($env:DOCKER_HOST -or $env:DOCKER_CONTEXT -or (docker context show) -ne 'desktop-linux' -or (docker context inspect --format '{{.Endpoints.docker.Host}}') -ne 'npipe:////./pipe/dockerDesktopLinuxEngine'){throw 'Local Docker only'}
$img='sha256:e997c5c37898ade0a2389ffee5e9e6f295ffedc2a1dd78e138043524a374b851'
$archive=Join-Path $env:TEMP ('rs27610-'+[guid]::NewGuid().ToString('N')+'.tar')
git archive --format=tar "--output=$archive" fc1edfb54c24fb7240ef904d1fb888a2e8744614 wp-includes wp-admin wp-settings.php wp-load.php wp-blog-header.php index.php wp-login.php wp-content/plugins/raspitajse-home wp-content/plugins/raspitajse-job-search wp-content/mu-plugins/raspitajse-job-seo.php

try {
docker run --rm --pull never --network none --memory 2g --cpus 2 -v "$archive`:/core.tar:ro" -v "$root/tools/private27610`:/kit:ro" -v "$PSScriptRoot`:/stage:ro" -v "$root/tools/local2763/db.sh:/db.sh:ro" -v "$root/tools/demo2764/data.php:/demo-data.php:ro" $img bash /stage/test-install.sh
if($LASTEXITCODE){throw "isolated install failed"}
} finally {Remove-Item -LiteralPath $archive}
