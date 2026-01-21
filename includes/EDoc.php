<?php
class EDoc
{
    private $uploadDir;

    public function __construct()
    {
        $this->uploadDir = __DIR__ . '/../uploads/';
        if (!file_exists($this->uploadDir)) {
            mkdir($this->uploadDir, 0777, true);
        }
    }

    public function upload($file)
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('DOC_') . '.' . $ext;
        $targetPath = $this->uploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            return $filename; // Return relative filename
        }

        return false;
    }

    public function getFilePath($filename)
    {
        return $this->uploadDir . $filename;
    }
}
?>