<?php
class Uploader {

    private static $allowedImages = ['image/jpeg','image/png','image/gif','image/webp','image/svg+xml'];
    private static $allowedDocs   = ['application/pdf','application/msword',
                                      'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                      'application/vnd.ms-excel',
                                      'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
    private static $maxSize = 10485760; // 10MB

    public static function upload($file, $type = 'any') {
        // Hibák ellenőrzése
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Feltöltési hiba: ' . $file['error']];
        }

        // Méret ellenőrzés
        if ($file['size'] > self::$maxSize) {
            return ['success' => false, 'message' => 'A fájl túl nagy (max. 10MB).'];
        }

        // MIME típus ellenőrzés
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        $allowed = [];
        if ($type === 'image')   $allowed = self::$allowedImages;
        elseif ($type === 'doc') $allowed = self::$allowedDocs;
        else                     $allowed = array_merge(self::$allowedImages, self::$allowedDocs);

        if (!in_array($mimeType, $allowed)) {
            return ['success' => false, 'message' => 'Nem engedélyezett fájltípus: ' . $mimeType];
        }

        // Mappa létrehozás (év/hónap)
        $yearMonth = date('Y/m');
        $uploadDir = UPLOAD_PATH . $yearMonth . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Egyedi fájlnév
        $ext          = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $safeName     = slugify(pathinfo($file['name'], PATHINFO_FILENAME));
        $filename     = $safeName . '_' . uniqid() . '.' . $ext;
        $destination  = $uploadDir . $filename;
        $relativePath = $yearMonth . '/' . $filename;

        // Mozgatás
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return ['success' => false, 'message' => 'Nem sikerült a fájl mentése.'];
        }

        // Képméretek
        $width = $height = null;
        if (in_array($mimeType, self::$allowedImages) && $mimeType !== 'image/svg+xml') {
            $imgInfo = getimagesize($destination);
            if ($imgInfo) {
                $width  = $imgInfo[0];
                $height = $imgInfo[1];
            }
        }

        // Adatbázisba mentés
        db()->execute(
            "INSERT INTO media (filename, original_name, mime_type, size, width, height, path, uploaded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [$filename, $file['name'], $mimeType, $file['size'], $width, $height, $relativePath, $_SESSION['user_id']]
        );

        return [
            'success'   => true,
            'id'        => db()->lastInsertId(),
            'filename'  => $filename,
            'path'      => $relativePath,
            'url'       => UPLOAD_URL . $relativePath,
            'mime_type' => $mimeType,
            'size'      => $file['size'],
            'width'     => $width,
            'height'    => $height,
        ];
    }

    // Fájl törlés
    public static function delete($mediaId) {
        $media = db()->queryOne("SELECT * FROM media WHERE id=?", [$mediaId]);
        if (!$media) return false;

        $filePath = UPLOAD_PATH . $media['path'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        db()->execute("DELETE FROM media WHERE id=?", [$mediaId]);
        return true;
    }
}