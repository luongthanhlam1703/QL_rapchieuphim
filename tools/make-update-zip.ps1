# Windows PowerShell 5.1 and PowerShell 7. This script never changes the Git index.
$ErrorActionPreference = 'Stop'
$utf8 = New-Object System.Text.UTF8Encoding($false)
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

function Read-Git([string] $Arguments, [string] $Directory) {
    $info = New-Object System.Diagnostics.ProcessStartInfo
    $info.FileName = 'git.exe'
    $info.Arguments = '-c core.quotepath=false ' + $Arguments
    $info.WorkingDirectory = $Directory
    $info.UseShellExecute = $false
    $info.CreateNoWindow = $true
    $info.RedirectStandardOutput = $true
    $info.RedirectStandardError = $true
    $info.StandardOutputEncoding = $utf8
    $process = [System.Diagnostics.Process]::Start($info)
    try {
        $errors = $process.StandardError.ReadToEndAsync()
        $output = $process.StandardOutput.ReadToEnd()
        $process.WaitForExit()
        $errorText = $errors.Result
        if ($process.ExitCode -ne 0) { throw "git $Arguments failed: $errorText" }
        return $output
    } finally { $process.Dispose() }
}

function Test-Excluded([string] $Path) {
    return $Path -match '(?i)(^|/)(vendor|node_modules|storage|\.git|\.npm-cache|Ma_nguon_do_an|update)(/|$)' -or
        $Path -match '(?i)^(public/(build|storage)|bootstrap/cache)(/|$)' -or
        $Path -match '(?i)(^|/)\.env($|[./])' -or
        $Path -match '(?i)(\.(log|sql)$|(^|/)update\.zip$)'
}

function Get-SafePath([string] $Root, [string] $Relative) {
    if ([System.IO.Path]::IsPathRooted($Relative) -or $Relative -match '(^|/)\.\.(/|$)') {
        throw "Unsafe relative path: $Relative"
    }
    $prefix = $Root.TrimEnd('\', '/') + [System.IO.Path]::DirectorySeparatorChar
    $full = [System.IO.Path]::GetFullPath((Join-Path $Root $Relative))
    if (-not $full.StartsWith($prefix, [System.StringComparison]::OrdinalIgnoreCase)) {
        throw "Path outside expected directory: $Relative"
    }
    return $full
}

function Assert-NoReparsePoint([string] $Path, [string] $Root) {
    $current = $Path
    while ($current.Length -ge $Root.Length) {
        if (Test-Path -LiteralPath $current) {
            $item = Get-Item -LiteralPath $current -Force
            if ($item.Attributes -band [System.IO.FileAttributes]::ReparsePoint) {
                throw "Refusing to follow a link: $current"
            }
        }
        if ($current -eq $Root) { break }
        $current = Split-Path -Parent $current
    }
}

$repo = (Read-Git 'rev-parse --show-toplevel' $PSScriptRoot).TrimEnd("`r", "`n")
$repo = [System.IO.Path]::GetFullPath($repo)
[void](Read-Git 'rev-parse --verify HEAD' $repo)

# Add only missing ignore rules, without staging them.
$ignorePath = Join-Path $repo '.gitignore'
$ignoreLines = @()
if (Test-Path -LiteralPath $ignorePath) { $ignoreLines = @(Get-Content -LiteralPath $ignorePath) }
$missing = @('update.zip', 'update/', 'UPDATE_NOTES.md' | Where-Object { $_ -notin $ignoreLines })
if ($missing.Count -gt 0) {
    [System.IO.File]::AppendAllText($ignorePath, "`r`n" + ($missing -join "`r`n") + "`r`n", $utf8)
}

$changed = Read-Git 'diff --name-only --no-renames -z HEAD --' $repo
$untracked = Read-Git 'ls-files --others --exclude-standard -z --' $repo
$paths = @((($changed + $untracked) -split "`0") |
    Where-Object { $_ -and -not (Test-Excluded $_) -and $_ -ne 'UPDATE_NOTES.md' } |
    Sort-Object -Unique)

$zipPath = Join-Path $repo 'update.zip'
$tempRoot = [System.IO.Path]::GetFullPath($env:TEMP)
$stage = Get-SafePath $tempRoot 'update_stage'
if ((Split-Path -Parent $stage) -ne $tempRoot.TrimEnd('\', '/')) { throw 'Unexpected staging directory.' }
Assert-NoReparsePoint $stage $tempRoot
if (Test-Path -LiteralPath $stage) {
    $links = @(Get-ChildItem -LiteralPath $stage -Recurse -Force |
        Where-Object { $_.Attributes -band [System.IO.FileAttributes]::ReparsePoint })
    if ($links.Count -gt 0) { throw 'Staging directory contains links; clean it manually before running.' }
    Remove-Item -LiteralPath $stage -Recurse -Force
}
# Remove stale output even when this run has no changes.
if (Test-Path -LiteralPath $zipPath) { Remove-Item -LiteralPath $zipPath -Force }
if ($paths.Count -eq 0) {
    Write-Host ([string]::Concat('Kh', [char]0x00F4, 'ng c', [char]0x00F3, ' thay ', [char]0x0111, [char]0x1ED5, 'i'))
    return
}

$update = Join-Path $stage 'update'
[void][System.IO.Directory]::CreateDirectory($update)
$deleted = New-Object 'System.Collections.Generic.List[string]'
foreach ($relative in $paths) {
    $source = Get-SafePath $repo $relative
    Assert-NoReparsePoint $source $repo
    if (-not (Test-Path -LiteralPath $source)) {
        $deleted.Add($relative)
        continue
    }
    if (-not (Test-Path -LiteralPath $source -PathType Leaf)) { throw "Expected a file: $relative" }
    if ($relative -eq 'DELETED_FILES.txt') { throw 'DELETED_FILES.txt is reserved for the deletion manifest.' }
    $target = Get-SafePath $update $relative
    [void][System.IO.Directory]::CreateDirectory((Split-Path -Parent $target))
    [System.IO.File]::Copy($source, $target, $true)
}
if ($deleted.Count -gt 0) {
    [System.IO.File]::WriteAllLines((Join-Path $update 'DELETED_FILES.txt'), $deleted, $utf8)
}
$notes = Join-Path $repo 'UPDATE_NOTES.md'
if (Test-Path -LiteralPath $notes -PathType Leaf) {
    Assert-NoReparsePoint $notes $repo
    [System.IO.File]::Copy($notes, (Join-Path $update 'UPDATE_NOTES.md'), $true)
}

try {
    $tar = Get-Command tar.exe -CommandType Application -ErrorAction SilentlyContinue
    # Some Windows tar builds replace Vietnamese characters with '?'. Use the
    # UTF-8 ZipArchive writer for non-ASCII entry names to preserve them exactly.
    $hasUnicodeNames = @(Get-ChildItem -LiteralPath $update -File -Recurse -Force |
        Where-Object { $_.FullName.Substring($stage.Length + 1) -match '[^\x00-\x7F]' }).Count -gt 0
    if ($tar -and -not $hasUnicodeNames) {
        Push-Location -LiteralPath $stage
        try {
            & $tar.Source -a -c -f $zipPath update
            if ($LASTEXITCODE -ne 0) { throw "tar failed with exit code $LASTEXITCODE" }
        } finally { Pop-Location }
    } else {
        $archive = [System.IO.Compression.ZipFile]::Open($zipPath, [System.IO.Compression.ZipArchiveMode]::Create)
        try {
            foreach ($file in Get-ChildItem -LiteralPath $update -File -Recurse -Force) {
                $entryName = $file.FullName.Substring($stage.Length + 1).Replace('\', '/')
                [void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $file.FullName, $entryName)
            }
        } finally { $archive.Dispose() }
    }

    $archive = [System.IO.Compression.ZipFile]::OpenRead($zipPath)
    try {
        $expected = @(Get-ChildItem -LiteralPath $update -File -Recurse -Force |
            ForEach-Object { $_.FullName.Substring($stage.Length + 1).Replace('\', '/') })
        $actual = @()
        $total = 0L
        foreach ($entry in $archive.Entries) {
            $name = $entry.FullName
            if ($name.Contains('\') -or -not $name.StartsWith('update/', [System.StringComparison]::Ordinal) -or
                $name -match '(^|/)\.\.(/|$)' -or (Test-Excluded $name.Substring(7))) {
                throw "Invalid ZIP entry: $name"
            }
            if (-not $name.EndsWith('/')) {
                $actual += $name
                $total += $entry.Length
            }
        }
        if ($actual.Count -ne $expected.Count -or @(Compare-Object $expected $actual).Count -ne 0) {
            throw 'ZIP contents do not match the staged files.'
        }
        $actual | Sort-Object | ForEach-Object { Write-Host $_ }
        Write-Host "Files: $($actual.Count); uncompressed bytes: $total"
    } finally { $archive.Dispose() }
    Write-Host "ZIP: $zipPath"
    Write-Host "ZIP bytes: $((Get-Item -LiteralPath $zipPath).Length)"
} catch {
    if (Test-Path -LiteralPath $zipPath) { Remove-Item -LiteralPath $zipPath -Force }
    throw
}
