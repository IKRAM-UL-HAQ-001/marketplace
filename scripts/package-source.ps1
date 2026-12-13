param(
    [string] $OutputPath = (Join-Path (Split-Path $PSScriptRoot -Parent) 'marketplace-source-sanitized.zip')
)

$ErrorActionPreference = 'Stop'
$repoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$outputFile = [System.IO.Path]::GetFullPath($OutputPath)
$rootPrefix = $repoRoot.TrimEnd([System.IO.Path]::DirectorySeparatorChar) + [System.IO.Path]::DirectorySeparatorChar
$excludedDirectories = @(
    '.git', '.agents', '.codex', '.aws', 'vendor', 'node_modules',
    'storage\app', 'storage\framework', 'storage\logs', 'storage\pail', 'public\storage'
)
$excludedFiles = @(
    '.env', '.env.backup', '.env.production', '.phpunit.result.cache',
    'auth.json', '.npmrc', '.yarnrc.yml', '.pypirc', 'hot',
    'npm-debug.log', 'yarn-error.log'
)

function Get-SourceFiles([string] $directory) {
    foreach ($file in Get-ChildItem -LiteralPath $directory -File -Force) {
        $file
    }

    foreach ($child in Get-ChildItem -LiteralPath $directory -Directory -Force) {
        $childRelative = $child.FullName.Substring($rootPrefix.Length).Replace('\', '/')
        $skip = $false

        foreach ($excluded in $excludedDirectories) {
            $excludedPath = $excluded.Replace('\', '/')
            if ($childRelative -eq $excludedPath -or
                $childRelative.StartsWith($excludedPath + '/', [System.StringComparison]::OrdinalIgnoreCase)) {
                $skip = $true
                break
            }
        }

        if (-not $skip -and -not ($child.Attributes -band [System.IO.FileAttributes]::ReparsePoint)) {
            Get-SourceFiles $child.FullName
        }
    }
}

if (-not $outputFile.StartsWith($rootPrefix, [System.StringComparison]::OrdinalIgnoreCase)) {
    throw 'The archive output must be inside the repository workspace.'
}

$outputRelative = $outputFile.Substring($rootPrefix.Length).Replace('\', '/')
$files = Get-SourceFiles $repoRoot | Where-Object {
    $relative = $_.FullName.Substring($rootPrefix.Length)
    $normalized = $relative.Replace('\', '/')
    $isExcludedDirectory = $false

    foreach ($directory in $excludedDirectories) {
        $directoryPattern = '^' + [regex]::Escape($directory.Replace('\', '/')) + '(?:/|$)'
        if ($normalized -match $directoryPattern) {
            $isExcludedDirectory = $true
            break
        }
    }

    -not $isExcludedDirectory -and
    $normalized -ne $outputRelative -and
    $_.Name -notin $excludedFiles -and
    ($_.Name -eq '.env.example' -or $_.Name -notmatch '^\.env\.') -and
    $_.Name -notmatch '(?i)(?:service[-_]?account.*|firebase.*adminsdk.*)\.json$|\.(?:pem|p12|pfx)$' -and
    $_.Name -notmatch '\.log$|\.zip$|\.sqlite$' -and
    -not ($normalized -match '^bootstrap/cache/[^/]+\.php$') -and
    -not ($normalized -match '^storage/[^/]+\.key$')
}

$outputDirectory = Split-Path -Parent $outputFile
New-Item -ItemType Directory -Path $outputDirectory -Force | Out-Null
if (Test-Path -LiteralPath $outputFile) {
    Remove-Item -LiteralPath $outputFile -Force
}

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
$archive = [System.IO.Compression.ZipFile]::Open(
    $outputFile,
    [System.IO.Compression.ZipArchiveMode]::Create
)

try {
    foreach ($file in $files) {
        $entryName = $file.FullName.Substring($rootPrefix.Length).Replace('\', '/')
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
            $archive,
            $file.FullName,
            $entryName,
            [System.IO.Compression.CompressionLevel]::Optimal
        ) | Out-Null
    }
}
finally {
    $archive.Dispose()
}

Write-Output "Created sanitized source archive: $outputFile"
