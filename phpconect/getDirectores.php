<?php
require_once 'config.php';

// Verificar que sea una petición GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(false, 'Método no permitido');
}

try {
    // Obtener todos los directores
    $query = "SELECT 
                d.id,
                d.nombre,
                d.nacionalidad,
                d.fecha_nacimiento,
                d.biografia,
                COUNT(p.id) as total_peliculas
              FROM directores d 
              LEFT JOIN peliculas p ON d.id = p.director_id
              GROUP BY d.id, d.nombre, d.nacionalidad, d.fecha_nacimiento, d.biografia
              ORDER BY d.nombre ASC";
    
    $result = $conn->query($query);
    
    if ($result === false) {
        sendResponse(false, 'Error al consultar directores');
    }
    
    $directores = [];
    while ($row = $result->fetch_assoc()) {
        // Calcular edad si hay fecha de nacimiento
        if ($row['fecha_nacimiento']) {
            $fecha_nac = new DateTime($row['fecha_nacimiento']);
            $hoy = new DateTime();
            $edad = $hoy->diff($fecha_nac)->y;
            $row['edad'] = $edad;
        } else {
            $row['edad'] = null;
        }
        
        $directores[] = $row;
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Directores obtenidos exitosamente',
        'directores' => $directores,
        'total' => count($directores)
    ]);
    
} catch (Exception $e) {
    sendResponse(false, 'Error interno del servidor');
} finally {
    $conn->close();
}
?>