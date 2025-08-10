<?php
require_once 'config.php';

// Verificar que sea una petición GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(false, 'Método no permitido');
}

try {
    // Obtener todas las películas con información de directores y casas productoras
    $query = "SELECT 
                p.id,
                p.titulo,
                p.ano,
                p.genero,
                p.presupuesto,
                p.actores_principales,
                p.descripcion,
                p.imagen_url,
                p.fecha_creacion,
                d.nombre as director_nombre,
                d.nacionalidad as director_nacionalidad,
                cp.nombre as casa_productora_nombre,
                cp.pais as casa_productora_pais,
                u.nombre as usuario_nombre
              FROM peliculas p 
              LEFT JOIN directores d ON p.director_id = d.id
              LEFT JOIN casas_productoras cp ON p.casa_productora_id = cp.id
              LEFT JOIN usuarios u ON p.usuario_id = u.id 
              ORDER BY p.fecha_creacion DESC";
    
    $result = $conn->query($query);
    
    if ($result === false) {
        sendResponse(false, 'Error al consultar películas');
    }
    
    $peliculas = [];
    while ($row = $result->fetch_assoc()) {
        // Formatear el presupuesto
        if ($row['presupuesto']) {
            $row['presupuesto_formateado'] = '$' . number_format($row['presupuesto'], 0, '.', ',');
        } else {
            $row['presupuesto_formateado'] = 'No disponible';
        }
        
        $peliculas[] = $row;
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Películas obtenidas exitosamente',
        'peliculas' => $peliculas,
        'total' => count($peliculas)
    ]);
    
} catch (Exception $e) {
    sendResponse(false, 'Error interno del servidor');
} finally {
    $conn->close();
}
?>