<?php

// Integración con WordPress y Wordfence.
define('WP_USE_THEMES', false);
require_once $_SERVER['DOCUMENT_ROOT'] . '/wordpress/wp-load.php';

// Configuración segura de CORS.
$allowedOrigin = getenv('SMARTPET_ALLOWED_ORIGIN');
$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($allowedOrigin && $requestOrigin === $allowedOrigin) {
    header("Access-Control-Allow-Origin: " . $allowedOrigin);
    header("Access-Control-Allow-Credentials: true");
    header("Vary: Origin");
}

header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
header("Content-Type: application/json; charset=UTF-8");

// Cabeceras de seguridad.
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: SAMEORIGIN");
header("Referrer-Policy: strict-origin-when-cross-origin");

// Manejo de solicitudes preflight.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Configuración mediante variables de entorno.
$dbHost = getenv('DB_HOST');
$db_name = getenv('DB_NAME');
$username = getenv('DB_USER');
$password = getenv('DB_PASSWORD');

$conn = null;

// Verificación de la configuración.
if (!$dbHost || !$db_name || !$username ||
    $password === false || $password === '' ||
    strtolower($username) === 'root') {

    http_response_code(500);

    echo json_encode([
        "error" => "Configuración de base de datos no válida."
    ]);

    exit();
}

try {
    $conn = new PDO(
        "mysql:host=" . $dbHost .
        ";dbname=" . $db_name .
        ";charset=utf8mb4",
        $username,
        $password
    );

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $conn->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

    $conn->setAttribute(
        PDO::ATTR_EMULATE_PREPARES,
        false
    );

} catch (PDOException $exception) {

    http_response_code(500);

    error_log("SmartPet: fallo de conexión a MySQL.");

    echo json_encode([
        "error" => "Error de conexión segura a la base de datos."
    ]);

    exit();
}

// Función auxiliar existente.
function sanitize_input($data) {

    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }

    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');

    return $data;
}