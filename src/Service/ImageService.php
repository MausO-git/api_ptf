<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class ImageService
{
    /**
     * Redimensionne l'image dans le ration demandé et crée un thumbnail
     *
     * @param UploadedFile $file
     * @param string $uploadDir
     * @param integer $ratioNum
     * @param integer $ratioDen
     * @return array
     */
    public function processImage(UploadedFile $file, string $uploadDir, int $ratioNum = 4, int $ratioDen = 3): array
    {
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $sourcePath = $file->getPathname();
        $src = imagecreatefromstring(file_get_contents($sourcePath));

        if (!$src) {
            throw new \RuntimeException("Impossible de lire l'image.");
        }

        $width = imagesx($src);
        $height = imagesy($src);

        $targetRatio = $ratioNum / $ratioDen;
        $currentRatio = $width / $height;

        if($currentRatio > $targetRatio) {
            //crop horizontal
            $newWidth = (int)($height * $targetRatio);
            $newHeight = $height;
            $srcX = (int)(($width - $newWidth) / 2);
            $srcY = 0;
        } else {
            //crop vertical
            $newWidth = $width;
            $newHeight = (int)($width / $targetRatio);
            $srcX = 0;
            $srcY = (int)(($height - $newHeight) / 2);
        }

        $cropped = imagecreatetruecolor($newWidth, $newHeight);

        // 🔥 Ajout pour préserver la transparence
        imagealphablending($cropped, false);
        imagesavealpha($cropped, true);
        $transparent = imagecolorallocatealpha($cropped, 0, 0, 0, 127);
        imagefill($cropped, 0, 0, $transparent);

        imagecopy($cropped, $src, 0, 0, $srcX, $srcY, $newWidth, $newHeight);

        //webP si possible
        $canWebP = function_exists('imagewebp');
        $ext = $canWebP ? 'webp' : 'jpg';

        $baseName = uniqid('cover_', true);
        $filename = $baseName.'.'.$ext;
        $thumbName = $baseName.'_thumb.'.$ext;

        //sauvegarde de l'image
        if($canWebP) {
            imagewebp($cropped, $uploadDir.'/'.$filename, 90);
        } else {
            imagejpeg($cropped, $uploadDir.'/'.$filename, 90);
        }

        //sauvegarde minia
        $thumb = imagescale($cropped, 400);
        if($canWebP){
            imagewebp($thumb, $uploadDir.'/'.$thumbName, 85);
        } else {
            imagejpeg($thumb, $uploadDir.'/'.$thumbName, 85);
        }

        //Libérer la mémoire
        imagedestroy($src);
        imagedestroy($cropped);
        imagedestroy($thumb);

        return [
            'cover' => $filename,
            'thumbnail' => $thumbName
        ];
    }
}