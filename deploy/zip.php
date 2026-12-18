<?php
// Uso: php deploy/zip.php <carpeta-origen> <archivo.zip>   (rutas con "/" para que cPanel las extraiga bien)
[$_, $src, $out] = $argv + [null, null, null];
$src = rtrim(str_replace('\\', '/', realpath($src)), '/');
@unlink($out);
$zip = new ZipArchive;
$zip->open($out, ZipArchive::CREATE) || exit("No se pudo crear $out\n");
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
$n = 0;
foreach ($it as $f) {
    $rel = substr(str_replace('\\', '/', $f->getPathname()), strlen($src) + 1);
    if ($f->isDir()) { $zip->addEmptyDir($rel); continue; }
    $zip->addFile($f->getPathname(), $rel);
    $n++;
}
$zip->close();
echo "$n archivos -> $out\n";
