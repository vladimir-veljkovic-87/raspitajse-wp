param([Parameter(Mandatory=$true)][string]$Folder)
. "$PSScriptRoot/../local2763/common.ps1"
$tag='rs2763trial'+[guid]::NewGuid().ToString('N')
$tag
foreach($n in 'site','database','box'){
 $v=$tag+'_'+$n
 if((docker volume ls -q) -contains $v){throw 'collision'}
 docker volume create --label "trial=$tag" $v | Out-Null
 if($LASTEXITCODE){throw 'volume'}
}
node backup.cjs restore $Folder $gd $tag
if($LASTEXITCODE){throw 'restore'}
docker run -d --network none --pull never --name $tag --label "trial=$tag" --cpus 2 --memory 3g -v "${tag}_site:/data" -v "${tag}_database:/database" -v "${tag}_box:/box" -v "${PWD}:/kit:ro" -v "${PSScriptRoot}:/demo:ro" $gd bash /demo/trial.sh
if($LASTEXITCODE){throw 'trial'}
