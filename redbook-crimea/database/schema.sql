-- SQL-скрипт создания базы данных для веб-ГИС "Красная книга Республики Крым"
-- СУБД: PostgreSQL с расширением PostGIS

-- Включение расширения PostGIS для работы с пространственными данными
CREATE EXTENSION IF NOT EXISTS postgis;

-- Таблица категорий статусов (справочник природоохранных категорий)
CREATE TABLE cat_status (
    id SERIAL PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    color_hex VARCHAR(7) NOT NULL DEFAULT '#CCCCCC',
    description TEXT
);

-- Таблица растений (основная информация о видах)
CREATE TABLE plants (
    id SERIAL PRIMARY KEY,
    lat_name VARCHAR(255) NOT NULL,
    rus_name VARCHAR(255) NOT NULL,
    description TEXT,
    status_id INTEGER NOT NULL REFERENCES cat_status(id) ON DELETE RESTRICT,
    search_vector tsvector,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Индекс для ускорения поиска по названиям
CREATE INDEX idx_plants_rus_name ON plants USING gin(to_tsvector('russian', rus_name));
CREATE INDEX idx_plants_lat_name ON plants(lat_name);
CREATE INDEX idx_plants_status ON plants(status_id);

-- Триггер для автоматического обновления полнотекстового поиска
CREATE OR REPLACE FUNCTION plants_search_vector_update() RETURNS trigger AS $$
BEGIN
    NEW.search_vector := setweight(to_tsvector('russian', COALESCE(NEW.rus_name, '')), 'A') ||
                         setweight(to_tsvector('simple', COALESCE(NEW.lat_name, '')), 'B');
    RETURN NEW;
END
$$ LANGUAGE plpgsql;

CREATE TRIGGER plants_search_update
    BEFORE INSERT OR UPDATE ON plants
    FOR EACH ROW
    EXECUTE FUNCTION plants_search_vector_update();

-- Таблица ареалов (пространственные данные о местах обитания видов)
CREATE TABLE areas (
    id SERIAL PRIMARY KEY,
    plant_id INTEGER NOT NULL REFERENCES plants(id) ON DELETE CASCADE,
    location_name VARCHAR(255),
    coordinates GEOMETRY(GEOMETRY, 4326) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Индекс GiST для пространственных запросов
CREATE INDEX idx_areas_coordinates ON areas USING GIST(coordinates);
CREATE INDEX idx_areas_plant ON areas(plant_id);

-- Таблица изображений (фотоматериалы растений)
CREATE TABLE images (
    id SERIAL PRIMARY KEY,
    plant_id INTEGER NOT NULL REFERENCES plants(id) ON DELETE CASCADE,
    file_url VARCHAR(500) NOT NULL,
    is_main BOOLEAN DEFAULT FALSE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_images_plant ON images(plant_id);
CREATE INDEX idx_images_main ON images(is_main) WHERE is_main = TRUE;

-- Представление для получения полной информации о растении с основным изображением
CREATE VIEW v_plants_full AS
SELECT 
    p.id,
    p.lat_name,
    p.rus_name,
    p.description,
    p.status_id,
    cs.code as status_code,
    cs.name as status_name,
    cs.color_hex as status_color,
    i.file_url as main_image_url
FROM plants p
JOIN cat_status cs ON p.status_id = cs.id
LEFT JOIN images i ON p.id = i.plant_id AND i.is_main = TRUE;

-- Начальное наполнение справочника категорий статусов
-- Категории согласно Красной книге Республики Крым
INSERT INTO cat_status (code, name, color_hex, description) VALUES
('0', 'Вероятно исчезнувшие', '#8B0000', 'Таксоны, известные ранее из отдельных местонахождений, которые не были подтверждены за последние 50 лет'),
('1', 'Находящиеся под угрозой исчезновения', '#DC143C', 'Таксоны, численность и ареал которых стремительно сокращаются'),
('2', 'Сокращающиеся в численности', '#FF4500', 'Таксоны, численность и ареал которых постепенно сокращаются'),
('3', 'Редкие', '#FFD700', 'Таксоны с естественно низкой численностью на ограниченной территории'),
('4', 'Неопределённые по статусу', '#FFFF00', 'Таксоны, сведения о которых недостаточны для точной оценки состояния'),
('5', 'Восстанавливаемые и восстанавливающиеся', '#90EE90', 'Таксоны, состояние которых улучшается благодаря мерам охраны');

-- Пример добавления тестовых данных (растения)
INSERT INTO plants (lat_name, rus_name, description, status_id) VALUES
('Paeonia taurica', 'Пион крымский', 'Эндемик Крыма. Многолетнее травянистое растение семейства Пионовые. Произрастает в горно-лесном поясе.', 2),
('Corydalis maeonis', 'Хохлатка мэотийская', 'Редкий вид рода Хохлатка. Встречается на скалистых склонах Южного берега Крыма.', 3),
('Iris pumila', 'Ирис карликовый', 'Многолетнее травянистое растение. Произрастает в степной зоне Крыма.', 2),
('Fritillaria montana', 'Рябчик горный', 'Луковичное многолетнее растение. Встречается в горных районах Крыма.', 3);

-- Пример добавления ареалов (координаты в формате WGS84)
INSERT INTO areas (plant_id, location_name, coordinates) VALUES
(1, 'Чатыр-Даг', ST_GeomFromText('POLYGON((34.35 44.75, 34.40 44.75, 34.40 44.78, 34.35 44.78, 34.35 44.75))', 4326)),
(1, 'Ай-Петри', ST_GeomFromText('POLYGON((34.05 44.45, 34.10 44.45, 34.10 44.48, 34.05 44.48, 34.05 44.45))', 4326)),
(2, 'Новый Свет', ST_GeomFromText('POINT(34.95 44.75)', 4326)),
(3, 'Тарханкут', ST_GeomFromText('POLYGON((32.50 45.35, 32.70 45.35, 32.70 45.45, 32.50 45.45, 32.50 45.35))', 4326)),
(4, 'Демерджи', ST_GeomFromText('POINT(34.42 44.73)', 4326));

-- Пример добавления изображений
INSERT INTO images (plant_id, file_url, is_main, description) VALUES
(1, '/assets/images/paeonia_taurica.jpg', TRUE, 'Пион крымский - цветок'),
(2, '/assets/images/corydalis_maeonis.jpg', TRUE, 'Хохлатка мэотийская'),
(3, '/assets/images/iris_pumila.jpg', TRUE, 'Ирис карликовый'),
(4, '/assets/images/fritillaria_montana.jpg', TRUE, 'Рябчик горный');

COMMENT ON DATABASE redbook_crimea IS 'База данных веб-ГИС Красная книга Республики Крым';
COMMENT ON TABLE plants IS 'Основная таблица с информацией о краснокнижных растениях';
COMMENT ON TABLE cat_status IS 'Справочник категорий природоохранного статуса';
COMMENT ON TABLE areas IS 'Пространственные данные об ареалах произрастания растений';
COMMENT ON TABLE images IS 'Изображения растений';
