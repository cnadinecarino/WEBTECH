<?php
namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;

final class UploadService
{
    public function prepare(?UploadedFile $file, string $type): ?string
    {
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) return null;
        if (!$file->isValid()) throw new \InvalidArgumentException('The image upload failed. Please select the image again.');
        if ($file->getSize() > 5 * 1024 * 1024) throw new \InvalidArgumentException('Choose an image smaller than 5 MB.');
        if (!in_array($type, ['products', 'avatars'], true)) throw new \InvalidArgumentException('Invalid image destination.');
        $info = @getimagesize($file->getTempName());
        if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new \InvalidArgumentException('Choose a real JPG, PNG, or WebP image. SVG and other file types are not accepted.');
        }
        if ($info[0] * $info[1] > 16000000) throw new \InvalidArgumentException('Choose an image below 16 megapixels.');
        if (!extension_loaded('gd')) throw new \InvalidArgumentException('Image processing is unavailable. Ask the administrator to enable the PHP GD extension.');
        $source = @imagecreatefromstring(file_get_contents($file->getTempName()));
        if (!$source) throw new \InvalidArgumentException('This image could not be decoded. Try another JPG or PNG.');
        if ($info['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($file->getTempName());
            $orientation = (int) ($exif['Orientation'] ?? 1);
            if (in_array($orientation, [2, 4, 5, 7], true)) imageflip($source, IMG_FLIP_HORIZONTAL);
            $angle = match ($orientation) { 3, 4 => 180, 5, 6 => -90, 7, 8 => 90, default => 0 };
            if ($angle) { $rotated = imagerotate($source, $angle, 0); imagedestroy($source); $source = $rotated; }
            $info[0] = imagesx($source); $info[1] = imagesy($source);
        }
        $size = $type === 'avatars' ? 320 : 960;
        $output = imagecreatetruecolor($size, $size);
        imagefill($output, 0, 0, imagecolorallocate($output, 240, 238, 230));
        // Avatars are center-cropped. Products fit wholly inside a square for clean lists.
        if ($type === 'avatars') {
            $crop = min($info[0], $info[1]);
            imagecopyresampled($output, $source, 0, 0, (int) (($info[0] - $crop) / 2), (int) (($info[1] - $crop) / 2), $size, $size, $crop, $crop);
        } else {
            $ratio = min(($size - 48) / $info[0], ($size - 48) / $info[1]);
            $w = max(1, (int) round($info[0] * $ratio)); $h = max(1, (int) round($info[1] * $ratio));
            imagecopyresampled($output, $source, (int) (($size - $w) / 2), (int) (($size - $h) / 2), 0, 0, $w, $h, $info[0], $info[1]);
        }
        $relative = 'uploads/' . $type . '/' . bin2hex(random_bytes(20)) . '.jpg';
        $directory = FCPATH . 'uploads/' . $type;
        if (!is_dir($directory)) mkdir($directory, 0755, true);
        try {
            if (!imagejpeg($output, FCPATH . $relative, 86)) throw new \RuntimeException('Image save failed.');
        } finally {
            imagedestroy($source); imagedestroy($output);
        }
        return $relative;
    }

    public function remove(?string $path): void
    {
        if ($path && preg_match('~^uploads/(products|avatars)/[a-f0-9]{40}\.jpg$~D', $path) && is_file(FCPATH . $path)) {
            unlink(FCPATH . $path);
        }
    }
}
