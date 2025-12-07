<?php

// Daten an Twig übergeben und rendern
echo $twig->render("login.twig", [
    "name" => $config["name"],
    "title" => "Login",
    "headline" => $config["headline_login"],
    "subline" => $config["subline"],
    "multisite" => $multisite,
    "errorMessage" => isset($errorMessage) ? $errorMessage : null,
]);
