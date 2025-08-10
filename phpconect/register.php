<?php
require_once 'config.php';

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método no permitido');
}

// Obtener datos JSON
$data = getJsonInput();

if (empty($data['nombre']) || empty($data['email']) || empty($data['password'])) {
    sendResponse(false, 'Todos los campos son requeridos');
}

$nombre = trim($data['nombre']);
$email = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
$password = $data['password'];

// Validaciones
if (strlen($nombre) < 2) {
    sendResponse(false, 'El nombre debe tener al menos 2 caracteres');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendResponse(false, 'Email no válido');
}

if (strlen($password) < 6) {
    sendResponse(false, 'La contraseña debe tener al menos 6 caracteres');
}

try {
    // Verificar si el email ya existe
    $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        sendResponse(false, 'Este email ya está registrado');
    }
    
    // Encriptar contraseña
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insertar nuevo usuario
    $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $nombre, $email, $hashedPassword);
    
    if ($stmt->execute()) {
        sendResponse(true, 'Usuario registrado exitosamente');
    } else {
        sendResponse(false, 'Error al registrar usuario');
    }
    
} catch (Exception $e) {
    if ($e->getCode() == 1062) { // Código de error para entrada duplicada
        sendResponse(false, 'Este email ya está registrado');
    } else {
        sendResponse(false, 'Error interno del servidor');
    }
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    $conn->close();
}
?>