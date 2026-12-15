param([switch]$Profile,[string[]]$Plans=@('basic','gold','platinum','diamond-base','diamond-extended'),[string]$Evidence = (Join-Path $env:TEMP ('rs2731-'+[guid]::NewGuid().ToString('N'))))
if ($Profile) { $Plans=@('basic') }
$ErrorActionPreference = 'Stop'
$sha = git rev-parse HEAD
if ($LASTEXITCODE -or (git status --porcelain)) { throw 'Run from a clean repository root' }
foreach ($plan in $Plans) {
if ($plan -notin @('basic','gold','platinum','diamond-base','diamond-extended')) { throw 'Unknown plan' }
$env:RS_PLAN=$plan
Write-Output "Testing $plan"
$env:RS_CONTAINER = 'rs2731-'+[guid]::NewGuid().ToString('N')
$command = 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; cd /fresh; test "$(git rev-parse HEAD)" = '+$sha+'; git diff --check 8768939fa959820dad569b43b379658eff6be800 HEAD; bash -n tools/mobile/start.sh; bash -n tools/mobile/version.sh; php -l tools/mobile/site.php; php -l tools/mobile/seo.php; php -l wp-content/mu-plugins/raspitajse-job-seo.php; php -l tools/mobile/packages.php; php -l wp-content/mu-plugins/raspitajse-first-contact.php; php -l wp-content/mu-plugins/raspitajse-applicant-view.php; php -l wp-content/themes/superio-child/wp-private-message/reply-message-form.php; php -l wp-content/themes/superio-child/functions.php; bash tools/mobile/start.sh'
$cid = docker run --rm -d --network none --name $env:RS_CONTAINER --mount "type=bind,source=$PWD,target=/repo,readonly" -w /fresh raspitajse-data-readiness-2715 bash -c $command
if ($LASTEXITCODE -or $cid -notmatch '^[a-f0-9]{64}$') {throw 'Docker start failed'}
try {
    $ready = $false
    for ($i=0;$i -lt 60;$i++) {
        Start-Sleep -Seconds 1
        docker exec $cid curl -fs -o /dev/null 'http://127.0.0.1:18731/?post_type=job_listing'
        if ($LASTEXITCODE -eq 0) { $ready=$true; break }
    }
    if (!$ready) {throw 'Local site not ready'}
    Write-Output "Clean clone $sha"
    if ($Profile) { node tools/mobile/browser.cjs $Evidence profile }
    else { node tools/mobile/browser.cjs (Join-Path $Evidence $plan) after }
    if ($LASTEXITCODE) {throw 'Browser tests failed'}
    docker exec $cid bash -c 'test ! -s /tmp/fatal && test -z "$(git status --porcelain)"'
    if ($LASTEXITCODE) {throw 'Fatal or unexpected worktree changes'}
    Write-Output "PASS $Evidence"
} finally {
    docker stop --timeout 2 $cid | Out-Null
}
}
