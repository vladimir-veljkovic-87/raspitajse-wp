. "$PSScriptRoot/common.ps1"
Project @('stop','-t','3','gateway','web')
Project @('stop','db')
