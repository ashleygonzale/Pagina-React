<?php
require_once 'config.php';

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método no permitido');
}

// Obtener datos JSON
$data = getJsonInput();

// Validar campo requerido
if (empty($data['id'])) {
    sendResponse(false, 'ID de película es requerido');
}

$id = intval($data['id']);

// Validación adicional
if ($id <= 0) {
    sendResponse(false, 'ID de película no válido');
}

try {
    // Verificar que la película existe
    $stmt = $conn->prepare("SELECT id, titulo FROM peliculas WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendResponse(false, 'Película no encontrada');
    }
    
    $pelicula = $result->fetch_assoc();
    
    // Eliminar película
    $stmt = $conn->prepare("DELETE FROM peliculas WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            sendResponse(true, 'Película "' . $pelicula['titulo'] . '" eliminada exitosamente');
        } else {
            sendResponse(false, 'No se pudo eliminar la película');
        }
    } else {
        sendResponse(false, 'Error al eliminar película');
    }
    
} catch (Exception $e) {
    sendResponse(false, 'Error interno del servidor');
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    $conn->close();
}
?>