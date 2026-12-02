<?php
// Variantes ligeras (WebP) de las imágenes del banco, generadas una vez y cacheadas en app/storage/cache/.
// 'blur' es diminuta y desenfocada en el servidor: la ven los estudiantes sin acceso, sin que se pueda recuperar el original.
const VARIANTES = ['thumb' => 480, 'view' => 1080, 'blur' => 40];

/** Devuelve la ruta del WebP cacheado (lo crea si hace falta) o null si no se puede generar. */
function variante(string $origen, string $ruta, string $tam): ?string {
    if (!isset(VARIANTES[$tam])) return null;
    $ext = strtolower(pathinfo($origen, PATHINFO_EXTENSION));
    $crear = ['jpg' => 'imagecreatefromjpeg', 'jpeg' => 'imagecreatefromjpeg', 'png' => 'imagecreatefrompng', 'webp' => 'imagecreatefromwebp'][$ext] ?? null;
    if (!$crear || !function_exists('imagewebp')) return null;

    $dir = STORAGE . '/cache';
    if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) return null;
    $dest = $dir . '/' . md5($ruta) . ".$tam.webp";
    if (is_file($dest) && filemtime($dest) >= filemtime($origen)) return $dest;

    $src = @$crear($origen);
    if (!$src) return null;
    $w = imagesx($src); $h = imagesy($src);
    $max = VARIANTES[$tam];
    if ($w > $max) { $nw = $max; $nh = (int)round($h * $max / $w); }
    else { $nw = $w; $nh = $h; }
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    if ($tam === 'blur') { for ($i = 0; $i < 3; $i++) imagefilter($dst, IMG_FILTER_GAUSSIAN_BLUR); }
    $ok = imagewebp($dst, $dest . '.tmp', $tam === 'blur' ? 60 : 80);
    imagedestroy($src); imagedestroy($dst);
    if (!$ok) return null;
    rename($dest . '.tmp', $dest);
    return $dest;
}
