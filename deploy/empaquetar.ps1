<#
 Genera release/lullage-cpanel.zip listo para subir a cPanel (no necesita Node ni SSH en el servidor).
 Uso (desde la raiz del proyecto):  powershell -ExecutionPolicy Bypass -File deploy/empaquetar.ps1
 Resultado:
   release/lullage-cpanel.zip
     lullage-app/   -> subir FUERA de public_html (codigo, vendor sin dependencias de desarrollo).
                     Incluye public/ original: opcion A (document root = lullage-app/public).
     public_html/   -> opcion B: copia de lo publico con index.php ya ajustado a ../lullage-app
#>
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root
if (Test-Path "$root\dev\php.ini") { $env:PHPRC = "$root\dev" }

Write-Host '1/5 Compilando assets (Tailwind + Alpine)...'
npm run build | Out-Null

$rel = Join-Path $root 'release'
if (Test-Path $rel) { Remove-Item -LiteralPath $rel -Recurse -Force }
$app = Join-Path $rel 'lullage-app'
$pub = Join-Path $rel 'public_html'
New-Item -ItemType Directory -Force $app, $pub | Out-Null

Write-Host '2/5 Copiando la aplicacion...'
foreach ($d in 'app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'public') {
    Copy-Item -LiteralPath (Join-Path $root $d) -Destination $app -Recurse
}
foreach ($f in 'artisan', 'composer.json', 'composer.lock', '.env.example') {
    Copy-Item -LiteralPath (Join-Path $root $f) -Destination $app
}
Get-ChildItem "$app\database" -Filter *.sqlite -Recurse | Remove-Item -Force
Get-ChildItem "$app\bootstrap\cache" -File | Where-Object { $_.Name -ne '.gitignore' } | Remove-Item -Force
foreach ($d in 'storage\app\private', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs') {
    New-Item -ItemType Directory -Force (Join-Path $app $d) | Out-Null
}

Write-Host '3/5 Instalando dependencias de produccion (composer --no-dev)...'
Push-Location $app
composer install --no-dev --optimize-autoloader --no-interaction --no-scripts | Out-Null
php artisan package:discover --ansi | Out-Null
Pop-Location

Write-Host '4/5 Preparando public_html...'
Copy-Item -Path (Join-Path $root 'public\*') -Destination $pub -Recurse
$index = Get-Content (Join-Path $pub 'index.php') -Raw
$index = $index.Replace("__DIR__.'/../", "__DIR__.'/../lullage-app/")
# La carpeta publica vive en public_html, no dentro de la app: Laravel debe saberlo (Vite, logo, etc.)
$index = $index.Replace('$app->handleRequest(', '$app->usePublicPath(__DIR__);' + "`n" + '$app->handleRequest(')
[IO.File]::WriteAllText((Join-Path $pub 'index.php'), $index, (New-Object System.Text.UTF8Encoding($false)))

Write-Host '5/5 Creando el zip...'
php "$root\deploy\zip.php" $rel "$rel\lullage-cpanel.zip"
Write-Host 'Listo: release\lullage-cpanel.zip'
