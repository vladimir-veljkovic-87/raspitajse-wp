$ErrorActionPreference='Stop'
if(Test-Path Env:RS_TEST_NONCE){throw 'Reserved fixture variable already set'}
$sha=git rev-parse HEAD
if($LASTEXITCODE -or $sha -notmatch '^[0-9a-f]{40}$' -or (git status --porcelain) -or !(Test-Path tools/restore/run.ps1)){throw 'Clean repository root required'}
foreach($mode in 'hpos','posts'){
Write-Output "Mode $mode"
$volume=docker volume create --label rs.disposable.restore
if($LASTEXITCODE -or $volume -notmatch '^[0-9a-f]{64}$'){throw 'Temporary volume required'}
try{
    $env:RS_TEST_NONCE=[guid]::NewGuid().ToString('N')
    $seal='source'
    foreach($phase in 'capture','restore'){
        $mount="type=volume,source=$volume,target=/transfer,volume-nocopy"
        if($phase -eq 'restore'){$mount+=',readonly'}
        $timer=[Diagnostics.Stopwatch]::StartNew()
        $result=docker run --rm --pull never --network none --mount "type=bind,source=$PWD,target=/repo,readonly" --mount $mount -e "ORDER_MODE=$mode" -e RS_TEST_NONCE -e "EXPECTED=$sha" -e "SEAL=$seal" -e "PHASE=$phase" -w /fresh raspitajse-data-readiness-2715 bash /repo/tools/restore/start.sh
        if($LASTEXITCODE){throw "Failed $phase"}
        foreach($line in $result){
            if($line -match '^seal ([a-f0-9]{64})$'){$seal=$Matches[1]}
            elseif($line -match '^PASS '){Write-Output $line}
        }
        if($seal -eq 'source' -or $result -notcontains "PASS $phase"){throw 'Incomplete run'}
        Write-Output "$phase seconds $([math]::Round($timer.Elapsed.TotalSeconds,2))"
    }
}finally{
    Remove-Item Env:RS_TEST_NONCE -ErrorAction SilentlyContinue
    docker volume rm $volume | Out-Null
    if($LASTEXITCODE){throw 'Volume cleanup failed'}
    Write-Output 'PASS transfer removed'
}
}
