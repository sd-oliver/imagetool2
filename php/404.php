<?php

// Daten an Twig übergeben und rendern
echo $twig->render("404.twig", [
    "name" => $config["name"],
    "headline" => "Login in die neue Bilderwelt",
    "subline" => $config["subline"],
    "auth" => $auth,
    "multisite" => $multisite,
    "errorMessage" => isset($errorMessage) ? $errorMessage : null,
]);
