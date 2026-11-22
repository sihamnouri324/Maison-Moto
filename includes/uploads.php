<?php
declare(strict_types=1);

function save_product_image(array $upload): string
{
    if (!isset($upload['error'], $upload['tmp_name'], $upload['size'])
        || $upload['error'] !== UPLOAD_ERR_OK
        || !is_uploaded_file($upload['tmp_name'])
        || $upload['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Le fichier image est invalide ou dépasse 5 Mo.');
    }

    $imageInfo = getimagesize($upload['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $mime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Formats autorisés : JPEG, PNG et WebP.');
    }

    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Le répertoire de dépôt des images est indisponible.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($upload['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('Impossible d’enregistrer l’image envoyée.');
    }

    return 'uploads/' . $filename;
}
