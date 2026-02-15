<?php
header('Content-Type: application/json');
require_once '../includes/functions.php';

$limit = isset($_GET['limit']) ? intval($_GET['limit']) : null;
$brands = getBrands($limit);

echo json_encode([
    'success' => true,
    'data' => $brands
]);
?>