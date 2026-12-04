<?php
require_once '../config/database.php';

// Obtener cuerpo de la petición (JSON de Angular o POST)
$raw_input = file_get_contents("php://input");
$data = json_decode($raw_input, true);

if (!$data || !is_array($data)) {
    if (!empty($_POST)) {
        $data = $_POST;
    } else {
        $data = [];
    }
}

// Sanitizar y asegurar valores predeterminados
$user_id                = isset($data['userId']) ? intval($data['userId']) : 1;
$customer_name          = !empty($data['customerName']) ? sanitize_input($data['customerName']) : 'Cliente SmartPet';
$customer_email         = !empty($data['customerEmail']) ? sanitize_input($data['customerEmail']) : 'cliente@petstore.com';
$address                = !empty($data['address']) ? sanitize_input($data['address']) : 'Ciudad de Panamá';
$city                   = !empty($data['city']) ? sanitize_input($data['city']) : 'Ciudad de Panamá';
$phone                  = !empty($data['phone']) ? sanitize_input($data['phone']) : '+507 6000-0000';
$subtotal               = isset($data['subtotal']) ? floatval($data['subtotal']) : 0.00;
$discount               = isset($data['discount']) ? floatval($data['discount']) : 0.00;
$shipping               = isset($data['shipping']) ? floatval($data['shipping']) : 0.00;
$total                  = isset($data['total']) ? floatval($data['total']) : ($subtotal - $discount + $shipping);
$coupon                 = !empty($data['coupon']) ? sanitize_input($data['coupon']) : null;
$payment_method         = !empty($data['paymentMethod']) ? sanitize_input($data['paymentMethod']) : 'Tarjeta de Crédito';
$paypal_transaction_id  = !empty($data['paypalTransactionId']) ? sanitize_input($data['paypalTransactionId']) : 'TRANS-' . time();
$items                  = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];

try {
    $conn->beginTransaction();

    // 1. Insertar orden principal en la tabla pedidos
    $query = "INSERT INTO pedidos 
        (usuario_id, nombre_cliente, email_cliente, direccion, ciudad, telefono, subtotal, descuento, envio, total, cupon_aplicado, metodo_pago, transaccion_paypal_id, estado) 
        VALUES 
        (:usuario_id, :nombre_cliente, :email_cliente, :direccion, :ciudad, :telefono, :subtotal, :descuento, :envio, :total, :cupon_aplicado, :metodo_pago, :transaccion_paypal_id, 'completado')";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([
        ':usuario_id'               => $user_id,
        ':nombre_cliente'          => $customer_name,
        ':email_cliente'         => $customer_email,
        ':direccion'             => $address,
        ':ciudad'                => $city,
        ':telefono'              => $phone,
        ':subtotal'              => $subtotal,
        ':descuento'             => $discount,
        ':envio'                 => $shipping,
        ':total'                 => $total,
        ':cupon_aplicado'        => $coupon,
        ':metodo_pago'           => $payment_method,
        ':transaccion_paypal_id' => $paypal_transaction_id
    ]);

    $order_id = $conn->lastInsertId();

    // 2. Insertar productos en detalle_pedidos y actualizar stock
    if (!empty($items)) {
        $item_query = "INSERT INTO detalle_pedidos (pedido_id, producto_id, cantidad, variante_seleccionada, precio_unitario) 
                       VALUES (:pedido_id, :producto_id, :cantidad, :variante, :precio_unitario)";
        $item_stmt = $conn->prepare($item_query);

        $stock_query = "UPDATE productos SET stock = GREATEST(0, stock - :cant) WHERE id = :pid";
        $stock_stmt = $conn->prepare($stock_query);

        foreach ($items as $item) {
            $pid = intval($item['productId']);
            $qty = isset($item['quantity']) ? intval($item['quantity']) : 1;
            $variant = isset($item['variant']) ? sanitize_input($item['variant']) : '';
            $unit_price = isset($item['price']) ? floatval($item['price']) : 0.00;

            if ($pid > 0) {
                $item_stmt->execute([
                    ':pedido_id'       => $order_id,
                    ':producto_id'     => $pid,
                    ':cantidad'        => $qty,
                    ':variante'        => $variant,
                    ':precio_unitario' => $unit_price
                ]);

                $stock_stmt->execute([
                    ':cant' => $qty,
                    ':pid'  => $pid
                ]);
            }
        }
    }

    $conn->commit();

    http_response_code(201);
    header("Content-Type: application/json; charset=UTF-8");
header("X-Content-Type-Options: nosniff");

// Respuesta JSON, no HTML. Se mantiene la codificacion JSON_HEX.
// nosemgrep: php.lang.security.injection.echoed-request.echoed-request
echo json_encode([
        "success" => true,
        "message" => "¡Compra registrada exitosamente!",
        "orderId" => "#ORD-" . (1000 + $order_id),
        "dbId" => (int)$order_id,
        "paypalTransactionId" => $paypal_transaction_id,
        "total" => $total
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        "error" => "Error al registrar la compra: " . $e->getMessage()
    ]);
}
?>
