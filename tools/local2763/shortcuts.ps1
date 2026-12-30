. "$PSScriptRoot/common.ps1"
$folder=Join-Path $private 'Precice'
if(!(Test-Path $folder)){ New-Item -ItemType Directory $folder | Out-Null }
$shell=New-Object -ComObject WScript.Shell
foreach($item in 'Start','Stop','Backup','Access'){
 $name=if($item -eq 'Access'){'Pristup nalozima'}else{"$item Raspitajse"}
 $file=Join-Path $folder "$name.lnk"
 if(Test-Path -LiteralPath $file){ throw 'Precica postoji' }
 $link=$shell.CreateShortcut($file)
 $link.TargetPath="$env:SystemRoot\System32\WindowsPowerShell\v1.0\powershell.exe"
 $link.Arguments='-NoProfile -STA -ExecutionPolicy RemoteSigned -File "'+$PSScriptRoot+'\'+$item+'.ps1"'
 $link.WorkingDirectory=$PSScriptRoot
 $link.Save()
}
