. "$PSScriptRoot/target.ps1"
$i=Read-Host '1 poslodavac oglasa, 2 kandidat, 3 drugi poslodavac'
if($i -notin '1','2','3'){throw 'Izaberite broj 1-3'}
$login=@('rs764e01','rs764c001','rs764e02')[[int]$i-1]
Write-Host "Korisnik: $login"
$pw=docker exec rs2763-web-1 php -r 'echo hash_hmac($argv[1],$argv[2],json_decode(file_get_contents($argv[3]))->key);' sha256 $login /data/rs764.json
if($LASTEXITCODE -or $pw -notmatch '^[a-f0-9]{64}$'){throw 'Proverite Start'}
Add-Type -AssemblyName System.Windows.Forms
$data=New-Object Windows.Forms.DataObject
$data.SetText($pw)
$data.SetData('ExcludeClipboardContentFromMonitorProcessing',[IO.MemoryStream]::new([byte[]](1,0,0,0)))
[Windows.Forms.Clipboard]::SetDataObject($data,$true)
Write-Host 'Nalepite lozinku sa Ctrl+V u roku od 45 sekundi.'
Start-Sleep 45
if([Windows.Forms.Clipboard]::GetText() -ceq $pw){[Windows.Forms.Clipboard]::Clear()}
