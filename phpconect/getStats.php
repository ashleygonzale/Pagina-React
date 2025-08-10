<?php
require_once 'config.php';

// Verificar que sea una petición GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(false, 'Método no permitido');
}

try {
    // Estadísticas generales
    $stats = [];
    
    // Total de películas
    $result = $conn->query("SELECT COUNT(*) as total FROM peliculas");
    $stats['total_peliculas'] = $result->fetch_assoc()['total'];
    
    // Total de directores
    $result = $conn->query("SELECT COUNT(*) as total FROM directores");
    $stats['total_directores'] = $result->fetch_assoc()['total'];
    
    // Total de casas productoras
    $result = $conn->query("SELECT COUNT(*) as total FROM casas_productoras");
    $stats['total_casas_productoras'] = $result->fetch_assoc()['total'];
    
    // Película más cara
    $result = $conn->query("SELECT p.titulo, p.presupuesto, d.nombre as director_nombre 
                           FROM peliculas p 
                           LEFT JOIN directores d ON p.director_id = d.id 
                           WHERE p.presupuesto IS NOT NULL 
                           ORDER BY p.presupuesto DESC 
                           LIMIT 1");
    $pelicula_cara = $result->fetch_assoc();
    $stats['pelicula_mas_cara'] = $pelicula_cara;
    
    // Película más antigua
    $result = $conn->query("SELECT p.titulo, p.ano, d.nombre as director_nombre 
                           FROM peliculas p 
                           LEFT JOIN directores d ON p.director_id = d.id 
                           ORDER BY p.ano ASC 
                           LIMIT 1");
    $pelicula_antigua = $result->fetch_assoc();
    $stats['pelicula_mas_antigua'] = $pelicula_antigua;
    
    // Película más reciente
    $result = $conn->query("SELECT p.titulo, p.ano, d.nombre as director_nombre 
                           FROM peliculas p 
                           LEFT JOIN directores d ON p.director_id = d.id 
                           ORDER BY p.ano DESC 
                           LIMIT 1");
    $pelicula_reciente = $result->fetch_assoc();
    $stats['pelicula_mas_reciente'] = $pelicula_reciente;
    
    // Director con más películas
    $result = $conn->query("SELECT d.nombre, COUNT(p.id) as total_peliculas, d.nacionalidad
                           FROM directores d 
                           LEFT JOIN peliculas p ON d.id = p.director_id 
                           GROUP BY d.id, d.nombre, d.nacionalidad
                           ORDER BY total_peliculas DESC 
                           LIMIT 1");
    $director_productivo = $result->fetch_assoc();
    $stats['director_mas_productivo'] = $director_productivo;
    
    // Casa productora más activa
    $result = $conn->query("SELECT cp.nombre, COUNT(p.id) as total_peliculas, cp.pais
                           FROM casas_productoras cp 
                           LEFT JOIN peliculas p ON cp.id = p.casa_productora_id 
                           GROUP BY cp.id, cp.nombre, cp.pais
                           ORDER BY total_peliculas DESC 
                           LIMIT 1");
    $productora_activa = $result->fetch_assoc();
    $stats['casa_productora_mas_activa'] = $productora_activa;
    
    // Géneros más populares
    $result = $conn->query("SELECT genero, COUNT(*) as total 
                           FROM peliculas 
                           GROUP BY genero 
                           ORDER BY total DESC 
                           LIMIT 5");
    $generos = [];
    while ($row = $result->fetch_assoc()) {
        $generos[] = $row;
    }
    $stats['generos_populares'] = $generos;
    
    // Décadas con más películas
    $result = $conn->query("SELECT 
                           CONCAT(FLOOR(ano/10)*10, 's') as decada,
                           COUNT(*) as total 
                           FROM peliculas 
                           GROUP BY FLOOR(ano/10) 
                           ORDER BY total DESC 
                           LIMIT 5");
    $decadas = [];
    while ($row = $result->fetch_assoc()) {
        $decadas[] = $row;
    }
    $stats['decadas_populares'] = $decadas;
    
    // Presupuesto promedio
    $result = $conn->query("SELECT AVG(presupuesto) as promedio 
                           FROM peliculas 
                           WHERE presupuesto IS NOT NULL");
    $promedio = $result->fetch_assoc()['promedio'];
    $stats['presupuesto_promedio'] = $promedio ? number_format($promedio, 2) : null;
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Estadísticas obtenidas exitosamente',
        'stats' => $stats
    ]);
    
} catch (Exception $e) {
    sendResponse(false, 'Error interno del servidor');
} finally {
    $conn->close();
}
?>