param([switch]$NoBrowser)
. "$PSScriptRoot/common.ps1"
Project @('start')
try {
 $running=$false
 if(Test-Path "$private/relay.pid"){
 $old=Get-Process -Id ([int](Get-Content "$private/relay.pid")) -ErrorAction SilentlyContinue
 $running=$old -and $old.ProcessName -eq 'node' -and $old.StartTime.Ticks.ToString() -eq (Get-Content "$private/relay.time")
 }
 if(!$running){
 foreach($port in 8025,8080){$l=[Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback,$port);$l.Start();$l.Stop()}
 $p=Start-Process -FilePath 'node.exe' -WorkingDirectory $PSScriptRoot -ArgumentList 'relay.cjs' -WindowStyle Hidden -PassThru
 $p.Id | Set-Content "$private/relay.pid"
 $p.StartTime.Ticks.ToString() | Set-Content "$private/relay.time"
 }
 for($i=0;$i -lt 45;$i++){
  Start-Sleep 1
  try {
   $a=Invoke-WebRequest -UseBasicParsing http://127.0.0.1:8080/ -TimeoutSec 8
   $b=Invoke-WebRequest -UseBasicParsing http://127.0.0.1:8025/ -TimeoutSec 5
   if($a.StatusCode -eq 200 -and $b.Content -match 'Lokalna'){break}
  }catch{}
 }
 if($i -eq 45){throw 'Sajt nije spreman'}
 Write-Host 'Sajt http://127.0.0.1:8080/   Admin http://127.0.0.1:8080/wp-admin/   Posta http://127.0.0.1:8025/'
 if(!$NoBrowser){Start-Process 'http://127.0.0.1:8080/'}
} catch { & "$PSScriptRoot/Stop.ps1"; throw }
