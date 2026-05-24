<?php
/**
 * API для работы с данными о растениях
 * Веб-ГИС "Красная книга Республики Крым"
 * 
 * Методы:
 * GET /api/plants.php?action=list - список всех растений
 * GET /api/plants.php?action=search&q=запрос - поиск растений
 * GET /api/plants.php?action=get&id=1 - получение информации о растении
 * GET /api/plants.php?action=areas - получение пространственных данных (GeoJSON)
 * GET /api/plants.php?action=statuses - список категорий статусов
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../database.php';

$db = Database::getInstance()->getConnection();
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            // Получение списка всех растений с информацией о статусе и основным изображением
            $stmt = $db->query("
                SELECT 
                    p.id,
                    p.lat_name,
                    p.rus_name,
                    LEFT(p.description, 200) as description,
                    cs.code as status_code,
                    cs.name as status_name,
                    cs.color_hex as status_color,
                    i.file_url as main_image_url
                FROM plants p
                JOIN cat_status cs ON p.status_id = cs.id
                LEFT JOIN images i ON p.id = i.plant_id AND i.is_main = TRUE
                ORDER BY p.rus_name
            ");
            $plants = $stmt->fetchAll();
            echo json_encode(['success' => true, 'data' => $plants]);
            break;
            
        case 'search':
            // Поиск растений по названию (русскому или латинскому) с использованием полнотекстового поиска
            $query = $_GET['q'] ?? '';
            if (empty($query)) {
                echo json_encode(['success' => false, 'error' => 'Не указан поисковый запрос']);
                break;
            }
            
            // Экранирование спецсимволов для tsquery
            $escapedQuery = pg_escape_string($query);
            
            $stmt = $db->prepare("
                SELECT 
                    p.id,
                    p.lat_name,
                    p.rus_name,
                    LEFT(p.description, 200) as description,
                    cs.code as status_code,
                    cs.name as status_name,
                    cs.color_hex as status_color,
                    i.file_url as main_image_url,
                    ts_rank(p.search_vector, to_tsquery('russian', :query || ':*')) as rank
                FROM plants p
                JOIN cat_status cs ON p.status_id = cs.id
                LEFT JOIN images i ON p.id = i.plant_id AND i.is_main = TRUE
                WHERE p.search_vector @@ to_tsquery('russian', :query || ':*')
                   OR p.rus_name ILIKE :like_query 
                   OR p.lat_name ILIKE :like_query
                ORDER BY rank DESC, p.rus_name
                LIMIT 50
            ");
            $stmt->execute([
                'query' => str_replace(['%', '_', '\\'], ['', '', ''], $escapedQuery),
                'like_query' => '%' . $escapedQuery . '%'
            ]);
            $plants = $stmt->fetchAll();
            echo json_encode(['success' => true, 'data' => $plants, 'count' => count($plants)]);
            break;
            
        case 'get':
            // Получение полной информации о растении
            $id = $_GET['id'] ?? 0;
            if (empty($id)) {
                echo json_encode(['success' => false, 'error' => 'Не указан ID растения']);
                break;
            }
            
            $stmt = $db->prepare("
                SELECT 
                    p.id,
                    p.lat_name,
                    p.rus_name,
                    p.description,
                    cs.code as status_code,
                    cs.name as status_name,
                    cs.color_hex as status_color,
                    cs.description as status_description
                FROM plants p
                JOIN cat_status cs ON p.status_id = cs.id
                WHERE p.id = :id
            ");
            $stmt->execute(['id' => $id]);
            $plant = $stmt->fetch();
            
            if (!$plant) {
                echo json_encode(['success' => false, 'error' => 'Растение не найдено']);
                break;
            }
            
            // Получение всех изображений
            $stmt = $db->prepare("SELECT file_url, is_main, description FROM images WHERE plant_id = :id");
            $stmt->execute(['id' => $id]);
            $plant['images'] = $stmt->fetchAll();
            
            // Получение ареалов
            $stmt = $db->prepare("
                SELECT 
                    id,
                    location_name,
                    ST_AsGeoJSON(coordinates) as coordinates_geojson
                FROM areas 
                WHERE plant_id = :id
            ");
            $stmt->execute(['id' => $id]);
            $areas = $stmt->fetchAll();
            foreach ($areas as &$area) {
                $area['coordinates'] = json_decode($area['coordinates_geojson']);
                unset($area['coordinates_geojson']);
            }
            $plant['areas'] = $areas;
            
            echo json_encode(['success' => true, 'data' => $plant]);
            break;
            
        case 'areas':
            // Получение всех ареалов в формате GeoJSON для отображения на карте
            $stmt = $db->query("
                SELECT 
                    a.id,
                    a.plant_id,
                    a.location_name,
                    p.rus_name,
                    p.lat_name,
                    cs.color_hex as status_color,
                    ST_AsGeoJSON(a.coordinates) as geojson
                FROM areas a
                JOIN plants p ON a.plant_id = p.id
                JOIN cat_status cs ON p.status_id = cs.id
            ");
            $areas = $stmt->fetchAll();
            
            $features = [];
            foreach ($areas as $area) {
                $geometry = json_decode($area['geojson']);
                $features[] = [
                    'type' => 'Feature',
                    'id' => $area['id'],
                    'geometry' => $geometry,
                    'properties' => [
                        'plant_id' => $area['plant_id'],
                        'rus_name' => $area['rus_name'],
                        'lat_name' => $area['lat_name'],
                        'location_name' => $area['location_name'],
                        'status_color' => $area['status_color']
                    ]
                ];
            }
            
            $geojson = [
                'type' => 'FeatureCollection',
                'features' => $features
            ];
            
            echo json_encode($geojson);
            break;
            
        case 'statuses':
            // Получение списка категорий статусов
            $stmt = $db->query("SELECT id, code, name, color_hex, description FROM cat_status ORDER BY code");
            $statuses = $stmt->fetchAll();
            echo json_encode(['success' => true, 'data' => $statuses]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Неизвестное действие']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Ошибка базы данных: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
