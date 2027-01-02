$ErrorActionPreference='Stop'
if([DateTimeOffset]::UtcNow -ge [datetimeoffset]'2027-01-02T17:15:00Z'){throw 'closed'}
$k=Join-Path $env:LOCALAPPDATA 'RaspitajseKeys'
if(!(Test-Path -LiteralPath $k)){throw 'key folder'}
$basic=[Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(32)).ToLowerInvariant()
$admin=(& ssh -T -o BatchMode=yes -o StrictHostKeyChecking=yes -o ClearAllForwardings=yes -o ConnectTimeout=8 raspitajse-hostinger 'set -eu; d="$HOME/deploy-tools/27611/runtime"; test "$(realpath -e "$d")" = /home/u601262303/deploy-tools/27611/runtime; test -f "$d/login" && test ! -L "$d/login" && test -O "$d/login" && test "$(stat -c %a:%h "$d/login")" = 600:1 || exit 4; base64 -w0 < "$d/login"' 2>$null)
if($LASTEXITCODE -or $admin -cnotmatch '^[A-Za-z0-9+/]{64}$'){throw 'private channel unavailable'}
$admin=[Text.Encoding]::ASCII.GetString([Convert]::FromBase64String($admin))
if($admin -cnotmatch '^[a-f0-9]{48}$'){throw 'format'}
$inputJson=@{basic=$basic;admin=$admin}|ConvertTo-Json -Compress
$path=Join-Path $k ('E-'+[guid]::NewGuid().ToString('N')+'.dpapi')
$sealed=ConvertFrom-SecureString (ConvertTo-SecureString $inputJson -AsPlainText -Force)
$stream=[IO.File]::Open($path,'CreateNew','Write','None')
try{$stream.Write([Text.Encoding]::ASCII.GetBytes($sealed));$stream.Flush($true)}finally{$stream.Dispose()}
if((ConvertFrom-SecureString (ConvertTo-SecureString ([IO.File]::ReadAllText($path))) -AsPlainText) -cne $inputJson){throw 'DPAPI'}
Write-Host ('Private bundle '+(Split-Path $path -Leaf))
$inputJson | node "$PSScriptRoot/open-private.cjs"
if($LASTEXITCODE){exit 1}
Write-Host 'PRIVATE_VERIFIED'
