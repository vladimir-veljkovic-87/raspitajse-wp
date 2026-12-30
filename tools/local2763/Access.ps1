. "$PSScriptRoot/common.ps1"
$i=Read-Host '1 urednik (admin), 2 poslodavac, 3 kandidat'
if($i -notin '1','2','3'){throw 'Izaberite broj 1-3'}
$pw=docker exec rs2763-web-1 php -r 'echo json_decode(file_get_contents($argv[1]))[$argv[2]-1];' /data/accounts $i
if($LASTEXITCODE -or $pw -notmatch '^[a-f0-9]{32}$'){throw 'Proverite Start'}
Add-Type -AssemblyName System.Windows.Forms
$data=New-Object Windows.Forms.DataObject
$data.SetText($pw)
$data.SetData('ExcludeClipboardContentFromMonitorProcessing',[IO.MemoryStream]::new([byte[]](1,0,0,0)))
[Windows.Forms.Clipboard]::SetDataObject($data,$true)
Write-Host 'Nalepite lozinku sa Ctrl+V u roku od 45 sekundi.'
Start-Sleep 45
if([Windows.Forms.Clipboard]::GetText() -ceq $pw){[Windows.Forms.Clipboard]::Clear()}
