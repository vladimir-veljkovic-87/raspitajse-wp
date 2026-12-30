. "$PSScriptRoot/target.ps1"
$folder=Join-Path $private 'Precice'
$path=Join-Path $folder 'Demo nalozi.lnk'
$list=Join-Path $folder 'Demo oglasi.url'
if((Test-Path $path) -or (Test-Path $list)){throw 'Existing shortcut'}
$shell=New-Object -ComObject WScript.Shell
$link=$shell.CreateShortcut($path)
$link.TargetPath="$env:SystemRoot\System32\WindowsPowerShell\v1.0\powershell.exe"
$link.Arguments='-NoProfile -STA -ExecutionPolicy RemoteSigned -File "'+$PSScriptRoot+'\Access.ps1"'
$link.WorkingDirectory=$PSScriptRoot
$link.Save()
Set-Content -LiteralPath $list -Encoding ASCII -Value "[InternetShortcut]`r`nURL=http://127.0.0.1:8080/?post_type=job_listing"
