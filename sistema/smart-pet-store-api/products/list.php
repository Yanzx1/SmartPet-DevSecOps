<?php
require_once '../config/database.php';

// Obtener parámetros opcionales
$category = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Construir consulta SQL
$query = "SELECT id, nombre, descripcion, precio, imagen_url, categoria, rating, stock FROM productos WHERE 1=1";

if (!empty($category) && $category !== 'todos') {
    $query .= " AND categoria = :categoria";
}
if (!empty($search)) {
    $query .= " AND (nombre LIKE :search OR descripcion LIKE :search)";
}

$stmt = $conn->prepare($query);

// Enlazar parámetros
if (!empty($category) && $category !== 'todos') {
    $stmt->bindParam(":categoria", $category);
}
if (!empty($search)) {
    $search_term = "%" . $search . "%";
    $stmt->bindParam(":search", $search_term);
}

$stmt->execute();
$products = [];

while ($row = $stmt->fetch()) {
    $product_id = $row['id'];
    
    // Obtener variantes
    $var_query = "SELECT nombre_variante FROM variantes_producto WHERE producto_id = :product_id";
    $var_stmt = $conn->prepare($var_query);
    $var_stmt->bindParam(":product_id", $product_id);
    $var_stmt->execute();
    $variants = $var_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Obtener reseñas
    $rev_query = "SELECT id, usuario_nombre as userName, rating, comentario as comment, fecha as date FROM resenas_producto WHERE producto_id = :product_id";
    $rev_stmt = $conn->prepare($rev_query);
    $rev_stmt->bindParam(":product_id", $product_id);
    $rev_stmt->execute();
    $reviews = $rev_stmt->fetchAll();
    
    // Mapear a la estructura del frontend
    $products[] = [
        "id" => (string)$row['id'],
        "name" => $row['nombre'],
        "description" => $row['descripcion'],
        "price" => (float)$row['precio'],
        "imageUrl" => $row['imagen_url'],
        "category" => $row['categoria'],
        "rating" => (float)$row['rating'],
        "reviewsCount" => count($reviews),
        "stock" => (int)$row['stock'],
        "variants" => $variants,
        "reviews" => $reviews
    ];
}

http_response_code(200);
echo json_encode($products);
?>
