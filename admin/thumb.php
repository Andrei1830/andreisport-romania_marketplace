<?php
require "../config.php";

// No session check — product images are public

$serverPath = __DIR__ . "/../uploads/products/";
$file = basename($_GET['f'] ?? '');

if (empty($file)) { http_response_code(404); exit; }

$found = null;
if (file_exists($serverPath . $file)) {
    $found = $serverPath . $file;
} else {
    foreach (['jpg', 'jpeg', 'png', 'webp', 'gif'] as $ext) {
        if (file_exists($serverPath . $file . '.' . $ext)) {
            $found = $serverPath . $file . '.' . $ext;
            break;
        }
    }
    if (!$found) {
        $files = glob($serverPath . $file . '*');
        if (!empty($files)) $found = $files[0];
    }
}

if (!$found) { http_response_code(404); exit; }

$info = getimagesize($found);
if (!$info) { http_response_code(415); exit; }

$mime = $info['mime'];
$srcW = $info[0];
$srcH = $info[1];

switch ($mime) {
    case 'image/jpeg': $src = imagecreatefromjpeg($found); break;
    case 'image/png':  $src = imagecreatefrompng($found);  break;
    case 'image/webp': $src = imagecreatefromwebp($found); break;
    case 'image/gif':  $src = imagecreatefromgif($found);  break;
    default: http_response_code(415); exit;
}

$size    = 120;
$ratio   = max($size / $srcW, $size / $srcH);
$newW    = (int)($srcW * $ratio);
$newH    = (int)($srcH * $ratio);
$offsetX = (int)(($newW - $size) / 2);
$offsetY = (int)(($newH - $size) / 2);

$tmp   = imagecreatetruecolor($newW, $newH);
$thumb = imagecreatetruecolor($size, $size);

imagecopyresampled($tmp, $src, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);
imagecopy($thumb, $tmp, 0, 0, $offsetX, $offsetY, $size, $size);

header('Content-Type: image/jpeg');
header('Cache-Control: max-age=86400');
imagejpeg($thumb, null, 85);

imagedestroy($src);
imagedestroy($tmp);
imagedestroy($thumb);
exit;