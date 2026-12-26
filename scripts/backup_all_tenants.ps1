<#
.SYNOPSIS
    Script Backup Otomatis Multi-Tenant SimKlinik & RME (Windows / Docker Desktop)
.DESCRIPTION
    Dapat dijadwalkan melalui Windows Task Scheduler setiap hari (mis. pukul 02:00).
    Menyimpan backup terkompresi (.zip) untuk db_klinik dan seluruh db_klinik_*
    serta membersihkan arsip lama sesuai RetentionDays.
#>
param(
    [string]$ContainerName = "klinik_rme_db",
    [string]$BackupDir = "C:\Backups\Klinik",
    [int]$RetentionDays = 30,
    [string]$RootPassword = ""
)

$ErrorActionPreference = "Stop"

# Ambil password root dari parameter atau environment variable DB_ROOT_PASSWORD
$RootPass = if (-not [string]::IsNullOrWhiteSpace($RootPassword)) { $RootPassword } else { $env:DB_ROOT_PASSWORD }
if ([string]::IsNullOrWhiteSpace($RootPass)) {
    throw "DB_ROOT_PASSWORD belum disetel. Setel environment variable DB_ROOT_PASSWORD atau kirim parameter -RootPassword."
}

if (-not (Test-Path $BackupDir)) {
    New-Item -ItemType Directory -Path $BackupDir -Force | Out-Null
}

$Stamp = Get-Date -Format "yyyyMMdd_HHmmss"
$SqlFile = Join-Path $BackupDir "simklinik_all_$Stamp.sql"
$ZipFile = Join-Path $BackupDir "simklinik_all_$Stamp.zip"

Write-Host "[INFO] $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss') Memulai backup dari container $ContainerName..."

$env:MYSQL_PWD = $RootPass
docker exec -e MYSQL_PWD=$RootPass $ContainerName `
    mysqldump -u root --all-databases --single-transaction --routines --triggers --events `
    | Out-File -FilePath $SqlFile -Encoding utf8

if (-not (Test-Path $SqlFile) -or (Get-Item $SqlFile).Length -eq 0) {
    throw "File backup SQL kosong atau gagal dibuat."
}

Compress-Archive -Path $SqlFile -DestinationPath $ZipFile -CompressionLevel Optimal -Force
Remove-Item $SqlFile -Force

Write-Host "[OK] $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss') Backup tersimpan: $ZipFile"

# Hapus arsip lebih lama dari RetentionDays
$Cutoff = (Get-Date).AddDays(-$RetentionDays)
Get-ChildItem -Path $BackupDir -Filter "simklinik_all_*.zip" |
    Where-Object { $_.LastWriteTime -lt $Cutoff } |
    Remove-Item -Force

Write-Host "[INFO] Pembersihan backup > $RetentionDays hari selesai."
