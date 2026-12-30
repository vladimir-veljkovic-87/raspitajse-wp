param([Parameter(Mandatory=$true)][string]$Target,[ValidateSet('enable','disable')][string]$Mode='enable')
$ErrorActionPreference='Stop'
$src=(Resolve-Path "$PSScriptRoot/../../wp-content/plugins/raspitajse-home").Path
if($Target -eq 'rs2763-web-1'){
 . "$PSScriptRoot/../demo2764/target.ps1"
 Confirm-Idle

} else {
 . "$PSScriptRoot/../local2763/common.ps1"
 if($Target -cnotmatch '^rs2763trial[a-f0-9]{32}$' -or (docker inspect -f '{{.Config.Labels.trial}}' $Target) -ne $Target){throw 'trial'}
 docker exec $Target test -f /tmp/trial764
 if($LASTEXITCODE){throw 'restore'}
}
if((docker inspect -f '{{.HostConfig.NetworkMode}}' $Target) -ne 'none'){throw 'network'}
$dest='/data/www/wp-content/plugins/raspitajse-home'
docker exec $Target test ! -L $dest
if($LASTEXITCODE){throw 'link'}
docker exec $Target test -e $dest
if($LASTEXITCODE -and $Mode -eq 'enable'){
 docker exec $Target mkdir $dest
 if($LASTEXITCODE){throw 'collision'}
 docker cp "$src/." "${Target}:$dest"
 if($LASTEXITCODE){throw 'copy'}
}
docker exec $Target test ! -L $dest
if($LASTEXITCODE){throw 'link'}
$existing=@(docker exec $Target ls -A $dest)
if($existing.Count -ne 4){throw 'unexpected plugin contents'}
foreach($f in Get-ChildItem -File $src){
 docker exec $Target test ! -L "$dest/$($f.Name)"
 if($LASTEXITCODE){throw 'linked file'}
 $sum=docker exec $Target sha256sum "$dest/$($f.Name)"
 if($LASTEXITCODE -or $sum.Split(' ')[0] -ne (Get-FileHash $f.FullName).Hash){throw 'different file'}
}
$temp=docker exec $Target mktemp -d /tmp/jobs2767.XXXXXXXX
if($temp -notmatch '^/tmp/jobs2767\.[A-Za-z0-9]{8}$'){throw 'temp'}
try {
 foreach($name in 'local.php'){
   docker cp "$PSScriptRoot/$name" "${Target}:$temp/$name"
   if($LASTEXITCODE){throw 'kit'}
 }
 docker exec $Target php -d sendmail_path=/bin/false -d memory_limit=512M "$temp/local.php" $Mode
 if($LASTEXITCODE){throw "local $LASTEXITCODE"}
} finally {
 docker exec $Target unlink "$temp/local.php"
 docker exec $Target rmdir $temp
}
