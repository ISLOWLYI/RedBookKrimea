<?php
/**
 * Конфигурационный файл для подключения к базе данных
 * Веб-ГИС "Красная книга Республики Крым"
 */

define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'redbook_crimea');
define('DB_USER', 'postgres');
define('DB_PASSWORD', 'postgres');

// Настройки приложения
define('APP_NAME', 'Красная книга Республики Крым');
define('APP_VERSION', '1.0.0');
define('BASE_URL', '/redbook-crimea/');

// Пути
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/assets/images/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB

// Настройки карты
define('MAP_DEFAULT_LAT', 44.95);
define('MAP_DEFAULT_LON', 34.10);
define('MAP_DEFAULT_ZOOM', 9);
define('MAP_MIN_ZOOM', 6);
define('MAP_MAX_ZOOM', 18);
