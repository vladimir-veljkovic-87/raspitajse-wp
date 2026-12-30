. "$PSScriptRoot/common.ps1"
$folder=Join-Path $private ('Backup-'+(Get-Date -Format yyyyMMdd-HHmmss))
New-Item -ItemType Directory $folder | Out-Null
$active=(docker inspect -f '{{.State.Running}}' rs2763-web-1) -eq 'true'
try {
 & ./Stop.ps1
 if((docker inspect -f '{{.State.ExitCode}}' rs2763-db-1) -ne '0'){throw 'DB stop'}
 node backup.cjs save $folder $gd
 if($LASTEXITCODE){throw 'Backup failed'}
 Write-Host "Backup: $folder"
} finally {if($active){ & ./Start.ps1 -NoBrowser }}
