param([string]$Tag)
. "$PSScriptRoot/../local2763/common.ps1"
if($Tag -notmatch '^rs2763trial[a-f0-9]{32}$' -or (docker inspect -f '{{.Config.Labels.trial}}' $Tag) -ne $Tag){throw 'not trial'}
docker stop -t 30 $Tag | Out-Null
if($LASTEXITCODE){throw 'stop'}
docker rm $Tag | Out-Null
foreach($n in 'site','database','box'){
 $v=$Tag+'_'+$n
 if((docker volume inspect --format '{{.Labels.trial}}' $v) -eq $Tag){docker volume rm $v|Out-Null}
}
