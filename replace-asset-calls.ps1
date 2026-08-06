# PowerShell script to replace asset() with public_asset() in all Blade files

Write-Host "Starting asset() to public_asset() replacement..." -ForegroundColor Green

# Counter for files modified
$filesModified = 0
$totalReplacements = 0

# Get all Blade files
$bladeFiles = Get-ChildItem -Path "resources\views" -Filter "*.blade.php" -Recurse

Write-Host "Found $($bladeFiles.Count) Blade files" -ForegroundColor Cyan

foreach ($file in $bladeFiles) {
    # Read file content
    $content = Get-Content $file.FullName -Raw -Encoding UTF8
    
    # Count occurrences before replacement
    $beforeCount = ([regex]::Matches($content, "asset\(")).Count
    
    if ($beforeCount -gt 0) {
        # Replace asset( with public_asset(
        # Using regex to match asset( but not public_asset(
        $newContent = $content -replace '(?<!public_)asset\(', 'public_asset('
        
        # Count occurrences after replacement
        $afterCount = ([regex]::Matches($newContent, "(?<!public_)asset\(")).Count
        
        # Only write if changes were made
        if ($content -ne $newContent) {
            Set-Content -Path $file.FullName -Value $newContent -Encoding UTF8 -NoNewline
            $replacements = $beforeCount - $afterCount
            $filesModified++
            $totalReplacements += $replacements
            Write-Host "  Modified: $($file.Name) - $replacements replacements" -ForegroundColor Yellow
        }
    }
}

Write-Host "`nReplacement complete!" -ForegroundColor Green
Write-Host "Files modified: $filesModified" -ForegroundColor Cyan
Write-Host "Total replacements: $totalReplacements" -ForegroundColor Cyan
Write-Host "`nDon't forget to run: php artisan view:clear" -ForegroundColor Magenta
