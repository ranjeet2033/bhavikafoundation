# Automated Backup Script for Bhavika Welfare Foundation
# Backs up: (1) MySQL database (bhavika_foundation) and (2) Full PHP source + uploaded files (images/ & storage/)
param(
    [string]$BackupRoot = "C:\xampp\htdocs\bhavikafoundation_backups"
)

$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$targetDir = Join-Path $BackupRoot $timestamp
New-Item -ItemType Directory -Path $targetDir -Force | Out-Null

$mysqldump = "C:\xampp\mysql\bin\mysqldump.exe"
$sqlFile = Join-Path $targetDir "bhavika_foundation_$timestamp.sql"
& $mysqldump -u root --routines --triggers --single-transaction bhavika_foundation | Out-File -FilePath $sqlFile -Encoding UTF8
if ($LASTEXITCODE -ne 0) {
    Write-Error "MySQL dump failed."
    exit 1
}

$zipFile = Join-Path $targetDir "bhavikafoundation_full_$timestamp.zip"
Compress-Archive -Path "C:\xampp\htdocs\bhavikafoundation\*" -DestinationPath $zipFile -CompressionLevel Optimal

Write-Output "Backup created:"
Write-Output "  SQL: $sqlFile ($((Get-Item $sqlFile).Length) bytes)"
Write-Output "  ZIP: $zipFile ($((Get-Item $zipFile).Length) bytes)"
