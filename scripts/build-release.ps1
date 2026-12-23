param(
    [string]$PhpPath = "php",
    [switch]$SkipDocumentationBuild
)

$ErrorActionPreference = "Stop"
$moduleRoot = Split-Path -Parent $PSScriptRoot
$moduleName = "dhldp"
$moduleSource = Get-Content -Raw -LiteralPath (Join-Path $moduleRoot "dhldp.php")
$versionMatch = [regex]::Match($moduleSource, '(?m)^\s*\$this->version\s*=\s*''([^'']+)'';')
if (-not $versionMatch.Success) {
    throw "Cannot determine the module version from dhldp.php."
}
$version = $versionMatch.Groups[1].Value
$distDir = Join-Path $moduleRoot "dist"
$stageRoot = Join-Path $distDir ".build"
$stageModule = Join-Path $stageRoot $moduleName
$zipPath = Join-Path $distDir ("{0}-{1}.zip" -f $moduleName, $version)

if (-not $SkipDocumentationBuild) {
    & $PhpPath (Join-Path $PSScriptRoot "build-html-docs.php")
    if ($LASTEXITCODE -ne 0) {
        throw "Documentation build failed."
    }
}

$required = @(
    "docs\user-guide-en.md",
    "docs\user-guide-en.html",
    "docs\module-description-en.md",
    "docs\module-description-en.html",
    "docs\benutzerhandbuch-de.md",
    "docs\benutzerhandbuch-de.html",
    "docs\modulbeschreibung-de.md",
    "docs\modulbeschreibung-de.html",
    "docs\manual-de-usuario-es.md",
    "docs\manual-de-usuario-es.html",
    "docs\descripcion-del-modulo-es.md",
    "docs\descripcion-del-modulo-es.html",
    "docs\podrecznik-uzytkownika-pl.md",
    "docs\podrecznik-uzytkownika-pl.html",
    "docs\opis-modulu-pl.md",
    "docs\opis-modulu-pl.html",
    "docs\manuale-utente-it.md",
    "docs\manuale-utente-it.html",
    "docs\descrizione-modulo-it.md",
    "docs\descrizione-modulo-it.html",
    "docs\guide-utilisateur-fr.md",
    "docs\guide-utilisateur-fr.html",
    "docs\description-module-fr.md",
    "docs\description-module-fr.html",
    "docs\documentation.css",
    "docs\documentation.js",
    "docs\silbersaiten-logo.jpg",
    "views\css\admin.css",
    "views\templates\admin\quick-start.tpl"
)

foreach ($relativePath in $required) {
    $requiredFile = Join-Path $moduleRoot $relativePath
    if (-not (Test-Path -LiteralPath $requiredFile -PathType Leaf)) {
        throw "Required release file is missing: $relativePath"
    }
    if ($relativePath.EndsWith('.html')) {
        $page = Get-Content -LiteralPath $requiredFile -Raw -Encoding UTF8
        if (-not $page.Contains("<h1>DHL Deutschepost $version ")) {
            throw "Rebuild the documentation for module $version before packaging: $relativePath"
        }
    }
}

New-Item -ItemType Directory -Force -Path $distDir | Out-Null
$resolvedModuleRoot = (Resolve-Path -LiteralPath $moduleRoot).Path
$resolvedDistDir = (Resolve-Path -LiteralPath $distDir).Path
if (-not $resolvedDistDir.StartsWith($resolvedModuleRoot, [System.StringComparison]::OrdinalIgnoreCase)) {
    throw "Refusing to use a staging directory outside the module root."
}

if (Test-Path -LiteralPath $stageRoot) {
    Remove-Item -LiteralPath $stageRoot -Recurse -Force
}
New-Item -ItemType Directory -Force -Path $stageModule | Out-Null

$excludedNames = @(
    ".git",
    ".github",
    ".gitignore",
    "scripts",
    ".idea",
    ".vscode",
    ".env",
    ".DS_Store",
    "dist",
    "node_modules",
    "tests",
    "tmp",
    ".phpunit.cache"
)
Get-ChildItem -LiteralPath $moduleRoot -Force | Where-Object { $excludedNames -notcontains $_.Name } | ForEach-Object {
    Copy-Item -LiteralPath $_.FullName -Destination $stageModule -Recurse -Force
}

# PrestaShop 9.0 reads the current back-office language's XML before the PHP version.
$descriptorPath = Join-Path $stageModule "config.xml"
[xml]$descriptor = Get-Content -Raw -LiteralPath $descriptorPath
$descriptor.module.version = $version
$descriptor.Save($descriptorPath)
Get-ChildItem -LiteralPath (Join-Path $stageModule "translations") -Filter "*.php" | Where-Object {
    $_.BaseName -match '^[a-z]{2}$' -and $_.BaseName -ne 'en'
} | ForEach-Object {
    Copy-Item -LiteralPath $descriptorPath -Destination (Join-Path $stageModule ("config_{0}.xml" -f $_.BaseName)) -Force
}

if (Test-Path -LiteralPath $zipPath) {
    Remove-Item -LiteralPath $zipPath -Force
}
$tar = Get-Command tar -ErrorAction Stop
& $tar.Source -a -c -f $zipPath -C $stageRoot $moduleName
if ($LASTEXITCODE -ne 0) {
    throw "Release archive creation failed."
}
Remove-Item -LiteralPath $stageRoot -Recurse -Force

Write-Output $zipPath
