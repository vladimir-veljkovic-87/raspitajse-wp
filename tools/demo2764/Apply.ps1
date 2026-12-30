param([switch]$Apply)
. "$PSScriptRoot/target.ps1"
Confirm-Idle
if((Invoke-DemoRead "SELECT COUNT(*) FROM wp_options WHERE option_name IN ('rs764_ids','rs764_flow_1','rs764_flow_2')") -eq 3){
 $unique=Invoke-DemoRead "SELECT COUNT(DISTINCT m.meta_value) FROM wp_postmeta m JOIN wp_posts p ON p.ID=m.post_id JOIN wp_users u ON u.ID=p.post_author WHERE m.meta_key='_rs764' AND p.post_status='publish' AND ((p.post_type IN ('employer','candidate') AND m.meta_value=u.user_login) OR (p.post_type='job_listing' AND m.meta_value=p.post_name))"
 if($unique -ne 170 -or (Invoke-DemoRead "SELECT COUNT(DISTINCT meta_value) FROM wp_usermeta WHERE meta_key='_rs764'") -ne 120){throw 'Marked records changed; preserved'}
 Write-Host 'Dataset registered. Skipping all rows including manual changes. No write.'
 return
}
if((Invoke-DemoRead "SELECT COUNT(*) FROM wp_posts WHERE post_name LIKE 'rs764%'") -ne 0 -or (Invoke-DemoRead "SELECT COUNT(*) FROM wp_users WHERE user_login LIKE 'rs764%' OR user_email LIKE 'rs764%'") -ne 0 -or (Invoke-DemoRead "SELECT COUNT(*) FROM wp_terms WHERE slug LIKE 'rs764%'") -ne 0){throw 'Existing data or incomplete set. Stop for review.'}
if((Invoke-DemoRead "SELECT COUNT(*) FROM wp_posts") -ne 31 -or (Invoke-DemoRead "SELECT MAX(ID) FROM wp_posts") -ne 31 -or (Invoke-DemoRead "SELECT MAX(ID) FROM wp_users") -ne 3){throw 'initial installation changed'}
Write-Host 'Plan: 20 employers, 100 candidates, 50 jobs, 2 applications, 2 PDFs, 2 conversations, 4 messages'
if(!$Apply){return}
$kit=$PSScriptRoot
$old=(Resolve-Path "$PSScriptRoot/../local2763").Path
& "$old/Backup.ps1"
$backup=Get-ChildItem $private -Directory -Filter 'Backup-*'|Sort-Object Name|Select-Object -Last 1
if(!$backup -or !(Test-Path "$($backup.FullName)/manifest.json")){throw 'backup'}
& "$old/Restore-Test.ps1" -Folder $backup.FullName
Confirm-DemoProject
Confirm-Idle
function Fingerprint {
 $d=Get-Content -Raw "$kit/prior.sh"|docker exec -i rs2763-db-1 bash -c 'tr -d "\r" | bash -e'
 if($LASTEXITCODE -or $d.Count -ne 5){throw 'fingerprint'}
 $d -join ','
}
$before=Fingerprint
$art=docker exec rs2763-web-1 bash -c 'cd /data; sha256sum accounts keys; find www/wp-content/uploads -type f -print0 |sort -z |xargs -0 sha256sum'
if($LASTEXITCODE){throw 'previous files'}
$dir='/tmp/rs764-'+[guid]::NewGuid().ToString('N')
try{
 docker stop -t 3 rs2763-gateway-1 |Out-Null
 if($LASTEXITCODE){throw 'stop gateway'}
 docker cp $kit "rs2763-web-1:$dir"
 if($LASTEXITCODE){throw 'copy'}
 docker exec rs2763-web-1 php -d zend.exception_ignore_args=1 -d sendmail_path=/bin/false "$dir/seed.php" apply
 if($LASTEXITCODE){throw 'seed'}
 docker exec rs2763-web-1 python3 "$dir/flow.py"
 if($LASTEXITCODE){throw 'forms'}
 docker exec rs2763-web-1 bash "$dir/verify.sh" live
 if($LASTEXITCODE){throw 'db'}
 if((Fingerprint) -ne $before){throw 'existing data drift'}
 $art |docker exec -i rs2763-web-1 bash -c 'cd /data; tr -d "\r" |sha256sum --quiet -c -'
 if($LASTEXITCODE){throw 'existing files drift'}
 Write-Host 'PASS previous records and files'
} finally {
 if($dir -match '^/tmp/rs764-[0-9a-f]{32}$'){docker exec rs2763-web-1 rm -rf -- $dir}
 & "$old/Start.ps1" -NoBrowser
}
