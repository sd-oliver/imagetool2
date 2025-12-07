<?php

date_default_timezone_set("Europe/Berlin"); // Korrekte Zeitzone einstellen

// Router
$requestedPage = basename(parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH), ".php");

if ($requestedPage == "thumbnail") {
  require_once __DIR__ . "/../php/thumbnail.php";
  exit();
}

require_once __DIR__ . "/../vendor/autoload.php";

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Symfony\Component\Yaml\Yaml;
use Dotenv\Dotenv;
use function GuzzleHttp\json_decode;

// Session starten
session_start();

// Dotenv initialisieren und Umgebungsvariablen laden
$dotenv = Dotenv::createImmutable(__DIR__ . "/../");
$dotenv->load();

// functions.php einbinden
require_once __DIR__ . "/../includes/functions.php";

// Twig initialisieren
$loader = new FilesystemLoader(__DIR__ . "/../templates");
$twig = new Environment($loader);

// Erstes Segment des Hostnames ermitteln
$multisite = explode(".", $_SERVER["HTTP_HOST"])[0];

// Multisite-Konfiguration einlesen
// Konfiguration einlesen
if (file_exists(__DIR__ . "/../config/{$multisite}.yaml")) {
  $config = Yaml::parseFile(__DIR__ . "/../config/{$multisite}.yaml");
} else {
  $config = Yaml::parseFile(__DIR__ . "/../config/default.yaml");
  $multisite = "default";
}

if (file_exists(__DIR__ . "/../config/{$multisite}_topics.yaml")) {
  $config_topics = Yaml::parseFile(__DIR__ . "/../config/{$multisite}_topics.yaml");
} else {
  $config_topics = Yaml::parseFile(__DIR__ . "/../config/default_topics.yaml");
}

if (file_exists(__DIR__ . "/../config/{$multisite}_styles.yaml")) {
  $config_styles = Yaml::parseFile(__DIR__ . "/../config/{$multisite}_styles.yaml");
} else {
  $config_styles = Yaml::parseFile(__DIR__ . "/../config/default_styles.yaml");
}

if (file_exists(__DIR__ . "/../config/{$multisite}_loras.yaml")) {
  $config_loras = Yaml::parseFile(__DIR__ . "/../config/{$multisite}_loras.yaml");
} else {
  $config_loras = Yaml::parseFile(__DIR__ . "/../config/default_loras.yaml");
}

// Auth
if ($requestedPage == "login" && $_SERVER["REQUEST_METHOD"] == "POST") {
  // Login
  $user = isset($_POST["user"]) ? $_POST["user"] : "";
  $password = isset($_POST["password"]) ? $_POST["password"] : "";

  if (login($user, $password)) {
    header("Location: /index.php");
    exit();
  } else {
    $errorMessage = "Das hat nicht geklappt.";
    include __DIR__ . "/../php/login.php";
  }
} elseif ($requestedPage == "logout") {
  // Logout
  logout();
  exit();
} elseif (checkAuth()) {
  // Auth erfolgreich
  $auth = true;

  // Routing
  if ($requestedPage == "") {
    $requestedPage = "index";
  }

  if (file_exists(__DIR__ . "/../php/{$requestedPage}.php")) {
    include __DIR__ . "/../php/{$requestedPage}.php";
  } else {
    include __DIR__ . "/../php/404.php";
  }
} else {
  // Loginmaske
  include __DIR__ . "/../php/login.php";
}
