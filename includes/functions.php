<?php

// Funktion zum Löschen eines Bildes
function delete($fileToDelete = "")
{
  global $multisite;
  $fileName = basename($fileToDelete);

  // Verzeichnisse definieren
  $uploadDir = "results/" . $multisite . "/";
  $trashDir = "trash/" . $multisite . "/";

  // Vollständige Pfade der Dateien
  $imagePath = $uploadDir . $fileName;
  $textPath = $uploadDir . pathinfo($fileName, PATHINFO_FILENAME) . ".txt"; // Textdatei mit gleichem Namen

  // Nachrichten sammeln
  $message = "";

  // Sicherheitsprüfungen
  if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true); // Ordner in "results" erstellen, falls nicht vorhanden
  }
  if (!is_dir($trashDir)) {
    mkdir($trashDir, 0755, true); // Ordner in "trash" erstellen, falls nicht vorhanden
  }

  // Verschiebe die Bilddatei, wenn sie existiert
  if (file_exists($imagePath)) {
    $newImagePath = $trashDir . $fileName;
    if (rename($imagePath, $newImagePath)) {
      $message .= "Bilddatei verschoben: " . htmlspecialchars($fileName) . "<br>";
    } else {
      $message .= "Fehler beim Verschieben der Bilddatei: " . htmlspecialchars($fileName) . "<br>";
    }
  } else {
    $message .= "Bilddatei nicht gefunden: " . htmlspecialchars($fileName) . "<br>";
  }

  // Verschiebe die zugehörige Textdatei, wenn sie existiert
  if (file_exists($textPath)) {
    $newTextPath = $trashDir . basename($textPath);
    if (rename($textPath, $newTextPath)) {
      $message .= "Textdatei verschoben: " . htmlspecialchars(basename($textPath)) . "<br>";
    } else {
      $message .= "Fehler beim Verschieben der Textdatei: " . htmlspecialchars(basename($textPath)) . "<br>";
    }
  } else {
    $message .= "Keine zugehörige Textdatei gefunden: " . htmlspecialchars(basename($textPath)) . "<br>";
  }
}

// Funktion zum Check, ob es sich um ein mobiles Gerät handelt
function is_mobile()
{
  $user_agent = $_SERVER["HTTP_USER_AGENT"] ?? "";
  $mobile_agents = ["Android", "iPhone", "iPod", "BlackBerry", "Windows Phone"];

  foreach ($mobile_agents as $device) {
    if (stripos($user_agent, $device) !== false) {
      return true;
    }
  }
  return false;
}

// Funktion zum Check der Authentifizierung
function checkAuth()
{
  global $config;

  if (isset($_SESSION["user"]) && $_SESSION["user"] == $config["auth_user"]) {
    return true;
  } else {
    return false;
  }
}

// Funktion zum Login
function login($user, $password)
{
  global $config;

  // Password-String für .ENV generieren
  $env_string = "AUTH_" . $user;
  $env_string = strtoupper($env_string);

  if (isset($config["auth_user"]) && isset($_ENV[$env_string]) && $user == $config["auth_user"] && $password == $_ENV[$env_string]) {
    $_SESSION["user"] = $user;
    return true;
  } else {
    return false;
  }
}

// Funktion zum Logout
function logout()
{
  session_destroy();
  header("Location: /login.php");
}

// Funktion zur Generierung von Debug-Ausgaben (im Modal)
function debug($title = "Debug", $message = "")
{
  global $errorMessage;
  if ($_ENV["DEBUG"] == "TRUE" && $message != "") {
    $errorMessage .= "<h3>" . $title . "</h3><p>" . nl2br($message) . "</p>";
  }
}

// Funktion zum Laden der Bilder aus dem Verzeichnis
function loadImages($directory)
{
  $images = [];
  if (is_dir($directory)) {
    $files = scandir($directory);
    foreach ($files as $file) {
      $extension = pathinfo($file, PATHINFO_EXTENSION);
      if (in_array($extension, ["jpg", "jpeg", "png", "gif"])) {
        // Prüfen, ob der Dateiname mit einem Timestring beginnt
        if (preg_match("/^\d{4}-\d{2}-\d{2}_/", $file)) {
          $images[] = $file;
        }
      }
    }

    // Sortiere die Bilder nach ihrem Dateinamen (alphabetisch, was dem Timestring entspricht)
    rsort($images);
  }
  return $images;
}

/**
 * Ersetzt Platzhalter in einem Prompt-Template durch Werte aus einem assoziativen Array.
 *
 * @param string $template Das Prompt-Template mit Platzhaltern.
 * @param array $data Das assoziative Array mit den Werten zur Ersetzung.
 * @return string Das Template mit ersetzten Werten.
 */
function replacePlaceholders($template, $data)
{
  // echo "<hr><br>Template: " . $template . "<br>";
  // echo "Data: " . print_r($data, true) . "<br>";

  foreach ($data as $key => $value) {
    $placeholder = "{" . strtoupper($key) . "}";
    $template = str_replace($placeholder, $value, $template);
  }

  // echo "Template: " . $template . "<br><hr>";
  return $template;
}

/**
 * Generiert einen Text basierend auf einem Prompt mit der OpenAI-API.
 *
 * @param string $prompt Der Prompt für die Textgenerierung.
 * @param float $temperature (optional) Die Temperatur für die Textgenerierung.
 * @param float $top_p (optional) Der Top-P-Wert für die Textgenerierung.
 * @param string $model (optional) Der Name des Modells. Standard ist 'gpt-4'.
 * @return array Ein JSON-Objekt mit dem generierten Text oder einer Fehlermeldung.
 */
function generateText($prompt, $temperature = 0.7, $top_p = 1.0, $model = "gpt-4o")
{
  $client = new \GuzzleHttp\Client();
  try {
    $response = $client->post("https://api.openai.com/v1/chat/completions", [
      "headers" => [
        "Authorization" => "Bearer " . $_ENV["OPENAI_API_KEY"],
        "Content-Type" => "application/json",
      ],
      "json" => [
        "model" => "gpt-4o",
        "messages" => [["role" => "user", "content" => $prompt]],
        "max_tokens" => 4000,
        "temperature" => 0.7,
        "top_p" => 0.9,
      ],
    ]);

    $data = json_decode($response->getBody(), true);
    if (isset($data["choices"][0]["message"]["content"])) {
      return [
        "status" => "success",
        "text" => $data["choices"][0]["message"]["content"],
      ];
    } else {
      return [
        "status" => "error",
        "message" => "No output from OpenAI API: " . print_r($data),
        "text" => "",
      ];
    }
  } catch (Exception $e) {
    return [
      "status" => "error",
      "message" => $e->getMessage(),
      "text" => "",
    ];
  }
}

function getDimensions(string $aspectRatio): array
{
  // Split the input string into width and height parts
  $parts = explode(":", $aspectRatio);
  if (count($parts) !== 2 || !is_numeric($parts[0]) || !is_numeric($parts[1])) {
    throw new InvalidArgumentException("Invalid aspect ratio format. Expected 'width:height'.");
  }

  // Convert the parts to integers
  $widthRatio = (int) $parts[0];
  $heightRatio = (int) $parts[1];

  // Calculate the scaling factor to ensure max dimension is 1440
  $scalingFactor = min(1440 / $widthRatio, 1440 / $heightRatio);

  // Scale the dimensions and round to integers
  $width = (int) round($widthRatio * $scalingFactor);
  $height = (int) round($heightRatio * $scalingFactor);

  return ["width" => $width, "height" => $height];
}

function generateImage($prompt = "", $ratio = "1:1", $lora = "")
{
  define("RESULTS_DIR", __DIR__ . "/../public/results/");

  global $config_loras;
  global $lora;
  global $idea;
  global $topic;
  global $multisite;
  global $model;
  global $raw;

  // Sicherheitsprüfungen
  $uploadDir = RESULTS_DIR . "{$multisite}";

  if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true); // Ordner in "results" erstellen, falls nicht vorhanden
  }

  $client = new \GuzzleHttp\Client();

  try {
    if ($lora != "") {
      $version = $config_loras["loras"][$lora]["version"];
      $endpoint = "https://api.replicate.com/v1/predictions";

      $dimensions = getDimensions($ratio);
      $height = $dimensions["height"];
      $width = $dimensions["width"];

      $response = $client->post($endpoint, [
        "headers" => [
          "Authorization" => "Token " . $_ENV["REPLICATE_API_KEY"],
          "Content-Type" => "application/json",
          "Prefer" => "wait",
        ],
        "json" => [
          "version" => $version,
          "input" => [
            "num_outputs" => 1,
            "prompt" => $prompt,
            "aspect_ratio" => "custom",
            "height" => $height,
            "width" => $width,
            "num_inference_steps" => 50,
            "output_format" => "jpg",
            "output_quality" => 95,
          ],
        ],
      ]);
    } else {
      $endpoint = "https://api.replicate.com/v1/models/black-forest-labs/{$model}/predictions";

      $response = $client->post($endpoint, [
        "headers" => [
          "Authorization" => "Token " . $_ENV["REPLICATE_API_KEY"],
          "Content-Type" => "application/json",
          "Prefer" => "wait",
        ],
        "json" => [
          "input" => [
            "prompt" => $prompt,
            "output_format" => "jpg",
            "aspect_ratio" => $ratio,
            "raw" => $raw,
            "safety_tolerance" => 2,
          ],
        ],
      ]);
    }

    $data = json_decode($response->getBody(), true);

    if (isset($data["output"])) {
      if (($model == "flux-pro" or $model == "flux-1.1-pro" or $model == "flux-1.1-pro-ultra") and $lora == "") {
        $imageUrl = $data["output"];
      } else {
        $imageUrl = $data["output"]["0"];
      }

      if ($imageUrl == "") {
        $output = var_dump($data);
        return [
          "status" => "error",
          "message" => "Bild-URL fehlerhaft: {$imageUrl}\n{$output}",
        ];
      }

      try {
        $imageContent = @file_get_contents($imageUrl);
        if ($imageContent === false) {
          throw new Exception("Bild kann nicht abgerufen werden: {$imageUrl}");
        }

        $fileName = generateFileName(date("Y-m-d_H-i-s"), $idea, $topic, $lora);
        $imagePath = RESULTS_DIR . "{$multisite}/{$fileName}.jpg";
        file_put_contents($imagePath, $imageContent);

        $imageInfo = getimagesize($imagePath);
        if ($imageInfo === false) {
          throw new Exception("Bildauflösung konnte nicht gelesen werden.");
        }
        [$width, $height] = $imageInfo;
        $imageSize = filesize($imagePath) / 1024;

        $textContent = "idea: \"{$idea}\"\n";
        $textContent .= "topic: \"{$topic}\"\n";
        $textContent .= "lora: \"{$lora}\"\n";
        $textContent .= "ratio: \"{$ratio}\"\n";
        $textContent .= "prompt: \"{$prompt}\"\n";
        $textContent .= "model: \"{$model}\"\n";
        $textContent .= "timestamp: " . date("Y-m-d H:i:s") . "\n";
        $textContent .= "file_name: \"{$fileName}.jpg\"\n";
        $textContent .= "image_size_kb: " . round($imageSize, 2) . "\n";
        $textContent .= "width: {$width}\n";
        $textContent .= "height: {$height}\n";

        $textPath = RESULTS_DIR . "{$multisite}/{$fileName}.txt";
        if (file_put_contents($textPath, $textContent) === false) {
          throw new Exception("YAML-Datei konnte nicht geschrieben werden: {$textPath}");
        }

        return [
          "status" => "success",
          "imageName" => "{$fileName}.jpg",
        ];
      } catch (Exception $e) {
        logError($e->getMessage());
        return [
          "status" => "error",
          "message" => $e->getMessage(),
        ];
      }
    } else {
      return [
        "status" => "error",
        "message" => "Keine Antwort der Replicate API.",
      ];
    }
  } catch (Exception $e) {
    return [
      "status" => "error",
      "message" => $e->getMessage(),
    ];
  }
}

function generateFileName($prefix, $idea, $topic, $lora)
{
  $name =
    "{$prefix}_" .
    preg_replace("/[^a-zA-Z0-9]/", "_", $idea) .
    "_" .
    preg_replace("/[^a-zA-Z0-9]/", "_", $topic) .
    "_" .
    preg_replace("/[^a-zA-Z0-9]/", "_", $lora);
  return rtrim(str_replace("__", "_", $name), "_");
}

function logError($message)
{
  file_put_contents(__DIR__ . "/error.log", "[" . date("Y-m-d H:i:s") . "] " . $message . "\n", FILE_APPEND);
}
