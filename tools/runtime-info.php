<?php

echo json_encode([
    'version' => PHP_VERSION,
    'version_id' => PHP_VERSION_ID,
    'drivers' => PDO::getAvailableDrivers(),
    'extensions' => array_map('strtolower', get_loaded_extensions()),
    'extension_dir' => ini_get('extension_dir'),
]);
