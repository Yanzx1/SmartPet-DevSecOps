<?php

require_once __DIR__ . '/../config/database.php';

// Credenciales de PayPal mediante variables de entorno.
define('PAYPAL_CLIENT_ID', getenv('PAYPAL_CLIENT_ID'));
define('PAYPAL_SECRET', getenv('PAYPAL_SECRET'));

$data = json_decode(file_get_contents("php://input"));

if (
    !empty($data->userId) &&
    !empty($data->total) &&
    !empty($data->paypalOrderId)
) {

    try {

        $conn->beginTransaction();

        $userId = (int)$data->userId;
        $name = trim($data->customerName);
        $email = trim($data->customerEmail);
        $address = trim($data->address);
        $city = trim($data->city);
        $phone = trim($data->phone);
        $subtotal = (float)$data->subtotal;
        $discount = (float)$data->discount;
        $shipping = (float)$data->shipping;
        $total = (float)$data->total;

        $coupon = isset($data->appliedCoupon)
            ? trim($data->appliedCoupon)
            : null;

        $paypalOrderId = trim($data->paypalOrderId);

        // 1. Insertar pedido principal.
        $query = "INSERT INTO pedidos (
            usuario_id,
            nombre_cliente,
            email_cliente,
            direccion,
            ciudad,
            telefono,
            subtotal,
            descuento,
            envio,
            total,
            cupon_aplicado
        ) VALUES (
            :usuario_id,
            :nombre,
            :email,
            :direccion,
            :ciudad,
            :telefono,
            :subtotal,
            :descuento,
            :envio,
            :total,
            :cupon
        )";

        $stmt = $conn->prepare($query);

        $stmt->bindParam(":usuario_id", $userId);
        $stmt->bindParam(":nombre", $name);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":direccion", $address);
        $stmt->bindParam(":ciudad", $city);
        $stmt->bindParam(":telefono", $phone);
        $stmt->bindParam(":subtotal", $subtotal);
        $stmt->bindParam(":descuento", $discount);
        $stmt->bindParam(":envio", $shipping);
        $stmt->bindParam(":total", $total);
        $stmt->bindParam(":cupon", $coupon);

        $stmt->execute();

        $pedidoId = $conn->lastInsertId();

        // 2. Insertar detalles del pedido.
        if (!empty($data->items) && is_array($data->items)) {

            $detQuery = "INSERT INTO detalle_pedidos (
                pedido_id,
                producto_id,
                cantidad,
                variante_seleccionada,
                precio_unitario
            ) VALUES (
                :pedido_id,
                :producto_id,
                :cantidad,
                :variante,
                :precio
            )";

            $detStmt = $conn->prepare($detQuery);

            foreach ($data->items as $item) {

                $productId = (int)$item->product->id;
                $qty = (int)$item->quantity;

                $variant = isset($item->selectedVariant)
                    ? $item->selectedVariant
                    : null;

                $price = (float)$item->product->price;

                $detStmt->bindParam(":pedido_id", $pedidoId);
                $detStmt->bindParam(":producto_id", $productId);
                $detStmt->bindParam(":cantidad", $qty);
                $detStmt->bindParam(":variante", $variant);
                $detStmt->bindParam(":precio", $price);

                $detStmt->execute();

                // 3. Descontar stock del producto.
                $stockQuery = "UPDATE productos
                    SET stock = GREATEST(0, stock - :qty)
                    WHERE id = :producto_id";

                $stockStmt = $conn->prepare($stockQuery);

                $stockStmt->bindParam(":qty", $qty);
                $stockStmt->bindParam(":producto_id", $productId);

                $stockStmt->execute();
            }
        }

        $conn->commit();

        http_response_code(201);

        echo json_encode([
            "message" => "Pedido guardado con éxito.",
            "pedidoId" => $pedidoId,
            "paypalOrderId" => $paypalOrderId
        ]);

    } catch (Throwable $e) {

        // Revertir únicamente si existe una transacción activa.
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        // Registrar el error sin exponer información sensible.
        error_log("SmartPet: error al guardar el pedido.");

        http_response_code(500);

        echo json_encode([
            "message" => "No se pudo guardar el pedido."
        ]);
    }

} else {

    http_response_code(400);

    echo json_encode([
        "message" => "Datos de pago de PayPal incompletos."
    ]);
}