<?php

// Löschen
if (isset($_GET["delete"])) {
    // Original übergebener Pfad
    $errorMessage = delete($_GET["delete"]);
} else {
    $errorMessage = "";
}

// Bilder aus dem Verzeichnis /public/results laden
$images = loadImages(__DIR__ . "/../public/results/{$multisite}");

// Daten an Twig übergeben und rendern
echo $twig->render("gallery.twig", [
    "title" => "Galerie",
    "name" => $config["name"],
    "images" => $images,
    "multisite" => $multisite,
    "errorMessage" => $errorMessage,
    "auth" => $auth,
]);
