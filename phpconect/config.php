<?php
// ========================================
// CONFIGURACIÓN CORS COMPLETA
// ========================================

// Configurar headers CORS ANTES que cualquier otra cosa
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Max-Age: 3600'); // Cache preflight por 1 hora
header('Content-Type: application/json; charset=utf-8');

// Manejar preflight requests (OPTIONS) - MEJORADO
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    // Log para debugging
    error_log("Preflight request recibida desde: " . ($_SERVER['HTTP_ORIGIN'] ?? 'unknown'));
    
    // Enviar respuesta exitosa para preflight
    http_response_code(200);
    exit(0);
}

// ========================================
// CONFIGURACIÓN DE ERROR REPORTING
// ========================================
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// ========================================
// CONFIGURACIÓN DE BASE DE DATOS
// ========================================
$servername = "localhost";
$username = "root";        // Usuario por defecto de XAMPP
$password = "";            // Contraseña por defecto de XAMPP (vacía)
$dbname = "peliculas";     // Nombre de tu base de datos

// ========================================
// CONEXIÓN A LA BASE DE DATOS
// ========================================
try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Verificar conexión
    if ($conn->connect_error) {
        throw new Exception("Conexión fallida: " . $conn->connect_error);
    }
    
    // Configurar charset
    if (!$conn->set_charset("utf8mb4")) {
        throw new Exception("Error configurando charset: " . $conn->error);
    }
    
} catch (Exception $e) {
    // Log del error
    error_log("Error de conexión DB: " . $e->getMessage());
    
    // Respuesta de error con CORS
    http_response_code(500);
    header('Access-Control-Allow-Origin: http://localhost:3000');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Error de conexión a la base de datos',
        'error' => $e->getMessage()
    ]);
    exit();
}

// ========================================
// FUNCIONES AUXILIARES
// ========================================

/**
 * Enviar respuesta JSON y terminar ejecución - MEJORADA
 */
function sendResponse($success, $message, $data = null, $httpCode = 200) {
    // Asegurar que las cabeceras CORS estén presentes
    if (!headers_sent()) {
        header('Access-Control-Allow-Origin: http://localhost:3000');
        header('Access-Control-Allow-Credentials: true');
        header('Content-Type: application/json; charset=utf-8');
    }
    
    http_response_code($httpCode);
    
    $response = [
        'success' => $success,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    // Log para debugging
    error_log("Respuesta enviada: " . json_encode(['success' => $success, 'code' => $httpCode]));
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

/**
 * Obtener datos JSON del body de la petición
 */
function getJsonInput() {
    $input = file_get_contents('php://input');
    
    if (empty($input)) {
        sendResponse(false, 'No se recibieron datos', null, 400);
    }
    
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        sendResponse(false, 'Error al procesar JSON: ' . json_last_error_msg(), null, 400);
    }
    
    return $data;
}

/**
 * Validar método HTTP
 */
function validateMethod($expectedMethod) {
    if ($_SERVER['REQUEST_METHOD'] !== $expectedMethod) {
        sendResponse(false, "Método $expectedMethod requerido", null, 405);
    }
}

/**
 * Log de debugging
 */
function logDebug($message) {
    $timestamp = date('Y-m-d H:i:s');
    $origin = $_SERVER['HTTP_ORIGIN'] ?? 'unknown';
    error_log("[$timestamp] [CineApp] [Origin: $origin] $message");
}

// ========================================
// VERIFICACIÓN DE CONEXIÓN
// ========================================
// Verificar que la base de datos tenga las tablas necesarias
try {
    $result = $conn->query("SHOW TABLES LIKE 'usuarios'");
    if ($result->num_rows === 0) {
        logDebug("ADVERTENCIA: Tabla 'usuarios' no existe");
    }
} catch (Exception $e) {
    logDebug("Error verificando tablas: " . $e->getMessage());
}

logDebug("Config.php cargado correctamente - CORS habilitado para http://localhost:3000");
?>