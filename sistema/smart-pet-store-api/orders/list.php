<?php
require_once '../config/database.php';

$user_id = isset($_GET['userId']) ? intval($_GET['userId']) : 0;
$action  = isset($_GET['action']) ? $_GET['action'] : '';

$query = "SELECT p.*, p.creado_en as date FROM pedidos p WHERE 1=1";

if ($user_id > 0 && $action !== 'admin') {
    $query .= " AND p.usuario_id = :user_id";
}

$query .= " ORDER BY p.id DESC";

$stmt = $conn->prepare($query);

if ($user_id > 0 && $action !== 'admin') {
    $stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
}

$stmt->execute();
$orders = [];

while ($row = $stmt->fetch()) {
    $order_id = $row['id'];
    
    // Obtener detalles de productos comprados en este pedido
    $item_query = "SELECT d.*, pr.nombre as productName, pr.imagen_url as imageUrl 
                   FROM detalle_pedidos d 
                   LEFT JOIN productos pr ON d.producto_id = pr.id 
                   WHERE d.pedido_id = :order_id";
    $item_stmt = $conn->prepare($item_query);
    $item_stmt->bindParam(":order_id", $order_id, PDO::PARAM_INT);
    $item_stmt->execute();
    $items = $item_stmt->fetchAll();

    // Generar resumen textual de productos
    $summary_parts = [];
    foreach ($items as $it) {
        $summary_parts[] = $it['cantidad'] . "x " . ($it['productName'] ? $it['productName'] : 'Producto #' . $it['producto_id']);
    }
    $summary = implode(", ", $summary_parts);

    $orders[] = [
        "id" => "#ORD-" . (1000 + $order_id),
        "dbId" => $order_id,
        "userId" => (int)$row['usuario_id'],
        "customerName" => $row['nombre_cliente'],
        "customerEmail" => $row['email_cliente'],
        "address" => $row['direccion'],
        "city" => $row['ciudad'],
        "phone" => $row['telefono'],
        "summary" => $summary,
        "subtotal" => (float)$row['subtotal'],
        "discount" => (float)$row['descuento'],
        "shipping" => (float)$row['envio'],
        "total" => (float)$row['total'],
        "coupon" => $row['cupon_aplicado'],
        "method" => $row['metodo_pago'] ? $row['metodo_pago'] : 'PayPal',
        "paypalTransactionId" => $row['transaccion_paypal_id'],
        "status" => ucfirst($row['estado']),
        "date" => $row['date'],
        "items" => array_map(function($it) {
            return [
                "productId" => (int)$it['producto_id'],
                "productName" => $it['productName'],
                "imageUrl" => $it['imageUrl'],
                "quantity" => (int)$it['cantidad'],
                "variant" => $it['variante_seleccionada'],
                "price" => (float)$it['precio_unitario']
            ];
        }, $items)
    ];
}

http_response_code(200);
echo json_encode($orders);
?>
