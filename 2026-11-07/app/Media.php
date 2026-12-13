<?php
final class Media {
    public static function upload(): ?string {
        $file = $_FILES['image'] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2097152)
            throw new DomainException('Upload failed. Choose an image up to 2 MB.');
        $tmp = $file['tmp_name'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? null;
        $info = @getimagesize($tmp);
        if (!$ext || !$info || $info['mime'] !== $mime || $info[0]*$info[1] > 24000000)
            throw new DomainException('Choose a valid JPEG, PNG or WebP image up to 24 megapixels.');
        $path = 'uploads/'.bin2hex(random_bytes(16)).'.'.$ext;
        if (!move_uploaded_file($tmp,dirname(__DIR__).'/'.$path))
            throw new DomainException('Cannot save the image. Check the uploads folder permissions.');
        return $path;
    }

    public static function remove(?string $path): void {
        if ($path && preg_match('~^uploads/[a-f0-9]{32}\.(jpg|png|webp)$~D',$path))
            @unlink(dirname(__DIR__).'/'.$path);
    }
}
