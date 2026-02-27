<?php

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function uploadImage($inputName, $folder) {

    if (!isset($_FILES[$inputName])) {
        return null;
    }

    if ($_FILES[$inputName]['error'] !== 0) {
        return null;
    }

    $uploadDir = __DIR__ . "/../uploads/" . $folder . "/";

    // تأكد المجلد موجود
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = time() . "_" . basename($_FILES[$inputName]['name']);
    $targetPath = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES[$inputName]['tmp_name'], $targetPath)) {
        return "uploads/" . $folder . "/" . $fileName;
    }

    return null;
}

