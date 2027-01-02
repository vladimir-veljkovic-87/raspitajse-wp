$ErrorActionPreference='Stop'
if($env:DOCKER_HOST -or (docker context inspect desktop-linux --format '{{.Endpoints.docker.Host}}') -ne 'npipe:////./pipe/dockerDesktopLinuxEngine'){throw 'local only'}
$vol='rs-e-'+[guid]::NewGuid().ToString('N')
$img='sha256:e997c5c37898ade0a2389ffee5e9e6f295ffedc2a1dd78e138043524a374b851'
$http='httpd@sha256:5f1037c652aeef1cba075073b478cccb3427c3926acf939f838f3eba33425b34'
$id=$null
docker --context desktop-linux volume create --label "trial=$vol" $vol | Out-Null
if($LASTEXITCODE){throw 'volume'}
try {
 $a=@('--pull','never','--security-opt','no-new-privileges','-v',($vol+':/lab'),'-v',($PSScriptRoot+':/kit:ro'))
 docker --context desktop-linux run --rm --network none @a $img python3 -B /kit/access_lab.py prepare
 if($LASTEXITCODE){throw 'prepare'}
 $id=docker --context desktop-linux run -d --network none @a $http sh /kit/access_lab.sh
 if($LASTEXITCODE -or $id -notmatch '^[0-9a-f]{64}$'){throw 'server'}
 docker --context desktop-linux run --rm --network "container:$id" @a $img python3 -B /kit/access_lab.py run
 if($LASTEXITCODE){docker --context desktop-linux logs --tail 8 $id;throw 'lab'}
}finally{
 if($id -match '^[0-9a-f]{64}$'){docker --context desktop-linux rm -f $id | Out-Null}
 $owner=docker --context desktop-linux volume inspect --format '{{.Labels.trial}}' $vol
 if($owner -cne $vol){throw 'volume identity'}
 docker --context desktop-linux volume rm $vol | Out-Null
 if($LASTEXITCODE){throw 'cleanup'}
}
