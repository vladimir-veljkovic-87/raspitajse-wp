. ./common.ps1
if ((docker volume ls -q --filter name=rs2763) -or (docker ps -aq --filter name=rs2763) -or (docker network ls -q --filter name=rs2763) -or (Test-Path $private)){throw 'Postoji instalacija'}
foreach($port in 8025,8080){$l=[Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback,$port);$l.Start();$l.Stop()}
New-Item -ItemType Directory -Path $private | Out-Null
$sid=[Security.Principal.WindowsIdentity]::GetCurrent().User.Value
icacls $private /inheritance:r /grant:r "*${sid}:(OI)(CI)F" | Out-Null
if($LASTEXITCODE){throw 'ACL'}
Project @('create')
& 'C:\Program Files\Git\bin\bash.exe' source.sh
if($LASTEXITCODE){throw 'Source'}
& ./shortcuts.ps1
& ./Start.ps1
