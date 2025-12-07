<?php
// Konfiguration
$thumbWidth = 800; // Breite der Thumbnails

// Bildpfad aus der Anfrage
$imagePath = __DIR__ . "/../public/" . $_GET["path"] ?? null;

// Eingaben prüfen
if (!$imagePath || !file_exists($imagePath)) {
    http_response_code(404);
    echo "Bild nicht gefunden.";
    exit();
}

// Prüfen, ob die Datei eine .jpg oder .png ist
$allowedExtensions = ["jpg", "jpeg", "png"];
$fileExtension = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));

if (!in_array($fileExtension, $allowedExtensions)) {
    http_response_code(400);
    echo "Ungültiges Dateiformat. Nur .jpg und .png sind erlaubt.";
    exit();
}

// Originalverzeichnis und Thumbnail-Ordner
$originalDir = dirname($imagePath);
$thumbDir = $originalDir . "/thumbs";

// Thumbnail-Verzeichnis prüfen und erstellen, falls es nicht existiert
if (!is_dir($thumbDir)) {
    if (!mkdir($thumbDir, 0777, true) && !is_dir($thumbDir)) {
        http_response_code(500);
        echo "Fehler beim Erstellen des Verzeichnisses für Thumbnails.";
        exit();
    }
}

// Dateiname des Bildes
$imageName = basename($imagePath);

// Pfad zum Thumbnail
$thumbPath = $thumbDir . "/" . $imageName;

// Thumbnail generieren, falls nicht vorhanden
if (!file_exists($thumbPath)) {
    createThumbnail($imagePath, $thumbPath, $thumbWidth);
}

// Thumbnail ausliefern
header("Content-Type: image/jpeg");
readfile($thumbPath);

// Funktion: Thumbnail generieren
function createThumbnail($sourcePath, $thumbPath, $thumbWidth)
{
    // Originalbild laden
    [$width, $height, $type] = getimagesize($sourcePath);
    $sourceImage = match ($type) {
        IMAGETYPE_JPEG => imagecreatefromjpeg($sourcePath),
        IMAGETYPE_PNG => imagecreatefrompng($sourcePath),
        default => null,
    };

    if (!$sourceImage) {
        throw new Exception("Ungültiges Bildformat.");
    }

    // Neue Maße berechnen
    $thumbHeight = (int) ($height * ($thumbWidth / $width));

    // Thumbnail erzeugen
    $thumbImage = imagecreatetruecolor($thumbWidth, $thumbHeight);
    imagecopyresampled(
        $thumbImage,
        $sourceImage,
        0,
        0,
        0,
        0,
        $thumbWidth,
        $thumbHeight,
        $width,
        $height
    );

    // Thumbnail speichern
    imagejpeg($thumbImage, $thumbPath, 50);

    // Speicher freigeben
    imagedestroy($sourceImage);
    imagedestroy($thumbImage);
}
