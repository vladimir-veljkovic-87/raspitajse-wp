param([Parameter(Mandatory=$true)][string]$Folder)
. "$PSScriptRoot/common.ps1"
$tag='rs2763trial'+[guid]::NewGuid().ToString('N')
$made=@()
try{
 foreach($n in 'site','database','box'){
  $v=$tag+'_'+$n
  if((docker volume ls -q) -contains $v){throw 'collision'}
  docker volume create --label "trial=$tag" $v | Out-Null
  if($LASTEXITCODE){throw 'volume'}
  $made+=$v
 }
 node backup.cjs restore $Folder $gd $tag
 if($LASTEXITCODE){throw 'restore'}
 docker run --rm --network none --pull never -v "${tag}_site:/data" -v "${tag}_database:/database" -v "${tag}_box:/box" -v "${PSScriptRoot}:/kit:ro" $gd bash /kit/trial.sh
 if($LASTEXITCODE){throw 'test'}
}finally{
 foreach($v in $made){if((docker volume inspect --format '{{.Labels.trial}}' $v) -eq $tag){docker volume rm $v | Out-Null}}
}
