<?php
// CORS - DEBE IR ANTES DE CUALQUIER OTRA COSA
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json; charset=utf-8");

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Incluir configuración SI EXISTS, si no, usar configuración inline
if (file_exists('config.php')) {
    require_once 'config.php';
} else {
    // Configuración de base de datos inline
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "peliculas";
    
    // Funciones auxiliares inline
    function sendResponse($success, $message, $data = null, $httpCode = 200) {
        http_response_code($httpCode);
        $response = [
            'success' => $success,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        if ($data !== null) {
            $response['data'] = $data;
        }
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit();
    }
    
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
    
    function validateMethod($expectedMethod) {
        if ($_SERVER['REQUEST_METHOD'] !== $expectedMethod) {
            sendResponse(false, "Método $expectedMethod requerido", null, 405);
        }
    }
    
    function logDebug($message) {
        error_log("[CineApp] $message");
    }
    
    // Conectar a la base de datos
    try {
        $conn = new mysqli($servername, $username, $password, $dbname);
        if ($conn->connect_error) {
            throw new Exception("Conexión fallida: " . $conn->connect_error);
        }
        $conn->set_charset("utf8mb4");
    } catch (Exception $e) {
        sendResponse(false, 'Error de conexión a la base de datos', null, 500);
    }
}

// Validar método POST
validateMethod('POST');

// Log de inicio
logDebug("Intento de login iniciado");

// Obtener datos JSON
$data = getJsonInput();

// Validar campos requeridos
if (empty($data['email']) || empty($data['password'])) {
    sendResponse(false, 'Email y contraseña son requeridos', null, 400);
}

$email = filter_var(trim($data['email']), FILTER_SANITIZE_EMAIL);
$password = $data['password'];

// Validar formato de email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendResponse(false, 'Email no válido', null, 400);
}

try {
    // Buscar usuario por email
    $stmt = $conn->prepare("SELECT id, nombre, email, password FROM usuarios WHERE email = ?");
    
    if (!$stmt) {
        throw new Exception("Error preparando consulta: " . $conn->error);
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        logDebug("Login fallido: Usuario no encontrado - $email");
        sendResponse(false, 'Credenciales incorrectas', null, 401);
    }
    
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // Verificar contraseña
    if (!password_verify($password, $user['password'])) {
        logDebug("Login fallido: Contraseña incorrecta - $email");
        sendResponse(false, 'Credenciales incorrectas', null, 401);
    }
    
    // Login exitoso
    logDebug("Login exitoso - Usuario: {$user['id']} ({$user['email']})");
    
    // Datos del usuario para enviar (sin contraseña)
    $userData = [
        'id' => $user['id'],
        'nombre' => $user['nombre'],
        'email' => $user['email']
    ];
    
    sendResponse(true, 'Login exitoso', [
        'user' => $userData,
        'session_token' => base64_encode($user['id'] . ':' . time()) // Token simple
    ]);
    
} catch (mysqli_sql_exception $e) {
    logDebug("Error MySQL en login: " . $e->getMessage());
    sendResponse(false, 'Error de base de datos', null, 500);
    
} catch (Exception $e) {
    logDebug("Error general en login: " . $e->getMessage());
    sendResponse(false, 'Error interno del servidor', null, 500);
    
} finally {
    if (isset($stmt) && $stmt) {
        $stmt->close();
    }
    if (isset($conn) && $conn) {
        $conn->close();
    }
}
?>