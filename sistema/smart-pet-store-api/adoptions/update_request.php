<?php
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->id) && !empty($data->status)) {
    
    $id = (int)$data->id;
    $status = trim($data->status);
    
    // Obtener ID de la mascota asociada
    $pet_q = "SELECT adopcion_id FROM solicitudes_adopcion WHERE id = :id";
    $pet_s = $conn->prepare($pet_q);
    $pet_s->execute([":id" => $id]);
    $pet_id = $pet_s->fetchColumn();
    
    if (!$pet_id) {
        http_response_code(404);
        echo json_encode(["message" => "Solicitud no encontrada."]);
        exit();
    }
    
    // Actualizar solicitud
    $query = "UPDATE solicitudes_adopcion SET estado = :status WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(":status", $status);
    $stmt->bindParam(":id", $id);
    
    if ($stmt->execute()) {
        // Actualizar estado de la mascota según la decisión
        $pet_status = ($status === 'aprobada') ? 'adoptado' : 'disponible';
        
        $up_query = "UPDATE adopciones SET estado = :pet_status WHERE id = :pet_id";
        $up_stmt = $conn->prepare($up_query);
        $up_stmt->bindParam(":pet_status", $pet_status);
        $up_stmt->bindParam(":pet_id", $pet_id);
        $up_stmt->execute();
        
        http_response_code(200);
        echo json_encode(["message" => "Solicitud actualizada a " . $status . " y estado de mascota actualizado a " . $pet_status]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Error al actualizar la solicitud."]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Datos incompletos."]);
}
?>
