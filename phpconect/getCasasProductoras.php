<?php
require_once 'config.php';

// Verificar que sea una petición GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(false, 'Método no permitido');
}

try {
    // Obtener todas las casas productoras
    $query = "SELECT 
                cp.id,
                cp.nombre,
                cp.pais,
                cp.fundacion_year,
                cp.descripcion,
                COUNT(p.id) as total_peliculas
              FROM casas_productoras cp 
              LEFT JOIN peliculas p ON cp.id = p.casa_productora_id
              GROUP BY cp.id, cp.nombre, cp.pais, cp.fundacion_year, cp.descripcion
              ORDER BY cp.nombre ASC";
    
    $result = $conn->query($query);
    
    if ($result === false) {
        sendResponse(false, 'Error al consultar casas productoras');
    }
    
    $casas_productoras = [];
    while ($row = $result->fetch_assoc()) {
        // Calcular años de existencia
        if ($row['fundacion_year']) {
            $anos_existencia = date('Y') - $row['fundacion_year'];
            $row['anos_existencia'] = $anos_existencia;
        } else {
            $row['anos_existencia'] = null;
        }
        
        $casas_productoras[] = $row;
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Casas productoras obtenidas exitosamente',
        'casas_productoras' => $casas_productoras,
        'total' => count($casas_productoras)
    ]);
    
} catch (Exception $e) {
    sendResponse(false, 'Error interno del servidor');
} finally {
    $conn->close();
}
?>