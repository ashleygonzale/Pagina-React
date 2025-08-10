<?php
require_once 'config.php';

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método no permitido');
}

// Obtener datos JSON
$data = getJsonInput();

// Validar campos requeridos
if (empty($data['id']) || empty($data['titulo']) || empty($data['director_id']) || empty($data['ano']) || empty($data['genero'])) {
    sendResponse(false, 'ID, título, director, año y género son requeridos');
}

$id = intval($data['id']);
$titulo = trim($data['titulo']);
$director_id = intval($data['director_id']);
$ano = intval($data['ano']);
$genero = trim($data['genero']);
$presupuesto = isset($data['presupuesto']) && !empty($data['presupuesto']) ? floatval($data['presupuesto']) : null;
$casa_productora_id = isset($data['casa_productora_id']) && !empty($data['casa_productora_id']) ? intval($data['casa_productora_id']) : null;
$actores_principales = isset($data['actores_principales']) ? trim($data['actores_principales']) : '';
$descripcion = isset($data['descripcion']) ? trim($data['descripcion']) : '';
$imagen_url = isset($data['imagen_url']) ? trim($data['imagen_url']) : null;

// Validaciones adicionales
if ($id <= 0) {
    sendResponse(false, 'ID de película no válido');
}

if (strlen($titulo) < 1) {
    sendResponse(false, 'El título no puede estar vacío');
}

if ($director_id <= 0) {
    sendResponse(false, 'Debe seleccionar un director válido');
}

if ($ano < 1900 || $ano > 2030) {
    sendResponse(false, 'El año debe estar entre 1900 y 2030');
}

if (strlen($genero) < 1) {
    sendResponse(false, 'El género no puede estar vacío');
}

// Validar URL de imagen si se proporciona
if (!empty($imagen_url) && !filter_var($imagen_url, FILTER_VALIDATE_URL)) {
    sendResponse(false, 'La URL de la imagen no es válida');
}

try {
    // Verificar que la película existe
    $stmt = $conn->prepare("SELECT id FROM peliculas WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendResponse(false, 'Película no encontrada');
    }
    
    // Verificar que el director existe
    $stmt_check = $conn->prepare("SELECT id FROM directores WHERE id = ?");
    $stmt_check->bind_param("i", $director_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows === 0) {
        sendResponse(false, 'El director seleccionado no existe');
    }
    
    // Verificar que la casa productora existe (si se proporciona)
    if ($casa_productora_id) {
        $stmt_check2 = $conn->prepare("SELECT id FROM casas_productoras WHERE id = ?");
        $stmt_check2->bind_param("i", $casa_productora_id);
        $stmt_check2->execute();
        $result_check2 = $stmt_check2->get_result();
        
        if ($result_check2->num_rows === 0) {
            sendResponse(false, 'La casa productora seleccionada no existe');
        }
        $stmt_check2->close();
    }
    
    // Actualizar película
    $stmt = $conn->prepare("UPDATE peliculas SET titulo = ?, director_id = ?, ano = ?, genero = ?, presupuesto = ?, casa_productora_id = ?, actores_principales = ?, descripcion = ?, imagen_url = ? WHERE id = ?");
    $stmt->bind_param("siisdisssi", $titulo, $director_id, $ano, $genero, $presupuesto, $casa_productora_id, $actores_principales, $descripcion, $imagen_url, $id);
    
    if ($stmt->execute()) {
        // Obtener la película actualizada con información relacionada
        $stmt2 = $conn->prepare("SELECT p.*, d.nombre as director_nombre, cp.nombre as casa_productora_nombre 
                                 FROM peliculas p 
                                 LEFT JOIN directores d ON p.director_id = d.id
                                 LEFT JOIN casas_productoras cp ON p.casa_productora_id = cp.id
                                 WHERE p.id = ?");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $result = $stmt2->get_result();
        $pelicula = $result->fetch_assoc();
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Película actualizada exitosamente',
            'pelicula' => $pelicula
        ]);
        
        $stmt2->close();
    } else {
        sendResponse(false, 'Error al actualizar película');
    }
    
} catch (Exception $e) {
    sendResponse(false, 'Error interno del servidor');
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($stmt_check)) {
        $stmt_check->close();
    }
    $conn->close();
}
?>