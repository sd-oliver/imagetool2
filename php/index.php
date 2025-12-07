<?php

// Löschen
if (isset($_GET["delete"])) {
    // Original übergebener Pfad
    $errorMessage = delete($_GET["delete"]);
} else {
    $errorMessage = "";
}

// GET-Parameter einlesen und in Session speichern
$idea = isset($_GET["idea"])
    ? $_GET["idea"]
    : (isset($_SESSION["idea"])
        ? $_SESSION["idea"]
        : "");
$topic = isset($_GET["topic"])
    ? $_GET["topic"]
    : (isset($_SESSION["topic"])
        ? $_SESSION["topic"]
        : "");
$lora = isset($_GET["lora"])
    ? $_GET["lora"]
    : (isset($_SESSION["lora"])
        ? $_SESSION["lora"]
        : "");
$ratio = isset($_GET["ratio"])
    ? $_GET["ratio"]
    : (isset($_SESSION["ratio"])
        ? $_SESSION["ratio"]
        : "1:1");
$style = isset($_GET["style"])
    ? $_GET["style"]
    : (isset($_SESSION["style"])
        ? $_SESSION["style"]
        : "");

$do = isset($_GET["do"]) ? $_GET["do"] : "";

// GET-Parameter in Session speichern
$_SESSION["idea"] = $idea;
$_SESSION["topic"] = $topic;
$_SESSION["lora"] = $lora;
$_SESSION["ratio"] = $ratio;
$_SESSION["style"] = $style;

// FLUX model
$model = isset($config["model"]) ? $config["model"] : "flux-schnell";
$raw = isset($config_styles["styles"][$style]["raw"])
    ? $config_styles["styles"][$style]["raw"]
    : false;

// Debugging
$errorMessage = "";

// Bild generieren, wenn alle notwendigen Parameter vorhanden sind
if (
    $_SERVER["REQUEST_METHOD"] === "GET" &&
    !empty($topic) &&
    !empty($ratio) &&
    $do === "generate"
) {
    // 1. Erstellung des Bildgenerierungs-Prompts
    // Prompt-Template laden
    if ($lora != "") {
        $conceptPrompt = file_get_contents(
            __DIR__ . "/../config/conceptprompt_lora.txt"
        );
    } else {
        $conceptPrompt = file_get_contents(
            __DIR__ . "/../config/conceptprompt.txt"
        );
    }

    // Parametrisierung des Bildgenerierungs-Prompts
    $context = isset($config_topics["topics"][$topic]["info"])
        ? $config_topics["topics"][$topic]["info"]
        : "";
    $images = isset($config_topics["topics"][$topic]["images"])
        ? $config_topics["topics"][$topic]["images"]
        : "";
    $template = isset($config_styles["styles"][$style]["prompt"])
        ? $config_styles["styles"][$style]["prompt"]
        : "";

    // LORA-Platzhalter ersetzen
    if ($lora !== "" && array_key_exists($lora, $config_loras["loras"])) {
        $lora_trigger =
            $config_loras["loras"][$lora]["trigger"] .
            ", " .
            $config_loras["loras"][$lora]["additional"] .
            ", ";
        $data = ["lora" => $lora_trigger];
        $template = replacePlaceholders($template, $data);
    } else {
        $data = ["lora" => ""];
        $template = replacePlaceholders($template, $data);
    }

    $data = [
        "idea" => $idea,
        "context" => $context,
        "images" => $images,
        "template" => $template,
    ];
    $conceptPrompt = replacePlaceholders($conceptPrompt, $data);

    debug("Konzept-Prompt", htmlspecialchars($conceptPrompt));

    // Prompt generieren
    $imagePrompt = generateText($conceptPrompt);

    if (isset($imagePrompt["error"])) {
        $imagePrompt = "";
        $errorMessage = $imagePrompt["error"];
        debug("Bildkonzept/Error", $errorMessage);
    } elseif (isset($imagePrompt["text"])) {
        $imagePrompt = $imagePrompt["text"];
        debug("Bildprompt", $imagePrompt);
    } else {
        $imagePrompt = "";
        $errorMessage = "Fehler beim Generieren des Bildkonzepts.";
        debug("Bildkonzept/Error", $errorMessage);
    }

    // 2. Bild generieren
    if ($_ENV["SHOWPROMPT"] == "TRUE") {
        // Prompt anzeigen zum Debuggen
        $imagePromptDisplay = $imagePrompt;
    } else {
        $result = generateImage($imagePrompt, $ratio, $lora);
        if ($result["status"] === "success") {
            $imageName = $result["imageName"];
        } else {
            $errorMessage .= $result["message"];
        }
    }
}

// Daten an Twig übergeben und rendern
echo $twig->render("index.twig", [
    "name" => $config["name"],
    "headline" => $config["headline"],
    "subline" => $config["subline"],
    "model" => $model,
    "auth" => $auth,
    "title" => "Generator",
    "is_mobile" => is_mobile(),
    "config_topics" => $config_topics["topics"],
    "config_styles" => $config_styles["styles"],
    "config_loras" => $config_loras["loras"],
    "config_ratios" => $config["ratios"],
    "multisite" => $multisite,
    "idea" => $idea,
    "topic" => $topic,
    "lora" => $lora,
    "ratio" => $ratio,
    "style" => $style,
    "imageName" => isset($imageName) ? $imageName : null,
    "imagePromptDisplay" => isset($imagePromptDisplay)
        ? $imagePromptDisplay
        : null,
    "errorMessage" => isset($errorMessage) ? $errorMessage : null,
]);
