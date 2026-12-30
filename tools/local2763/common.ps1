$ErrorActionPreference='Stop'
Set-Location $PSScriptRoot
$private=Join-Path $env:LOCALAPPDATA 'Raspitajse2763'
$image='sha256:c07fba030730d8cd085683d74a2b69afe551bb12ad8b652a5b7ab40a90b1d532'
if ($env:DOCKER_HOST -or $env:DOCKER_CONTEXT -or (docker context show) -ne 'desktop-linux' -or (docker context inspect --format '{{.Endpoints.docker.Host}}') -ne 'npipe:////./pipe/dockerDesktopLinuxEngine'){throw 'Potreban je lokalni Docker Desktop'}
if((docker image inspect raspitajse-data-readiness-2715 --format '{{.Id}}') -ne $image){throw 'Nepoznata Docker slika'}
function Project([string[]]$arguments){
 docker compose -p rs2763 -f compose.yaml @arguments
 if($LASTEXITCODE){throw 'Compose nije uspeo'}
}

$gd='sha256:e997c5c37898ade0a2389ffee5e9e6f295ffedc2a1dd78e138043524a374b851'
if((docker image inspect rs2763-php:8.3.37-gd --format '{{.Id}}') -ne $gd){throw 'GD image mismatch'}
