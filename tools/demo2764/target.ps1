$ErrorActionPreference='Stop'
. "$PSScriptRoot/../local2763/common.ps1"
function Confirm-DemoProject {
 foreach($s in 'web','db','gateway'){
    $c=(docker inspect "rs2763-$s-1" | ConvertFrom-Json)[0]
    if(!$c.State.Running -or $c.Config.Labels.'com.docker.compose.project' -ne 'rs2763' -or $c.Config.Labels.'com.docker.compose.service' -ne $s -or $c.HostConfig.PortBindings.PSObject.Properties.Name -or $c.Mounts.Destination -contains '/var/run/docker.sock'){throw 'target'}
    $p=@{web=@($gd,1800,1100000000,'none','rs2763_site');db=@($image,1200,650000000,'none','rs2763_database');gateway=@($image,256,250000000,'rs2763_front','rs2763_box')}[$s]
    if($c.Image -ne $p[0] -or $c.HostConfig.Memory -ne $p[1]*1MB -or $c.HostConfig.NanoCpus -ne $p[2] -or $c.HostConfig.NetworkMode -ne $p[3] -or $c.Mounts.Name -notcontains $p[4]){throw "identity $s"}
 }
 if((docker network inspect rs2763_front --format '{{.Internal}} {{len .Containers}}') -ne 'true 1'){throw 'network'}
 $ports=@(Get-NetTCPConnection -State Listen -LocalPort 8080,8025)
 if($ports.Count -ne 2 -or @($ports|Where-Object {$_.LocalAddress -ne '127.0.0.1' -or $_.OwningProcess -ne (Get-Content "$private/relay.pid")}).Count){throw 'bind'}
 docker exec rs2763-web-1 bash -c 'cd /data/www && sha256sum -c --quiet /data/manifest && test -f /data/ready && test ! -e /tmp/trial764'
 if($LASTEXITCODE){throw 'baseline'}
}
function Invoke-DemoRead([string]$query){
 $v=docker exec rs2763-db-1 mariadb --socket=/sql/mysql.sock -N localwp -e "START TRANSACTION READ ONLY; $query; ROLLBACK;"
 if($LASTEXITCODE){throw 'read'}
 $v
}
function Confirm-Idle {
 if((Invoke-DemoRead "SELECT COUNT(*) FROM wp_postmeta WHERE meta_key='_edit_lock' AND CAST(meta_value AS UNSIGNED)>UNIX_TIMESTAMP()-300") -ne 0){throw 'active editor'}
 if(Get-NetTCPConnection -LocalPort 8080 -State Established -ErrorAction SilentlyContinue){throw 'active HTTP'}
}
Confirm-DemoProject
