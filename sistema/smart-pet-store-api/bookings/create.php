<?php
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->petId) && !empty($data->ownerId) && !empty($data->vetId) && !empty($data->date) && !empty($data->timeSlot)) {
    
    $petId = (int)$data->petId;
    $ownerId = (int)$data->ownerId;
    $vetId = (int)$data->vetId;
    $date = trim($data->date);
    $timeSlot = trim($data->timeSlot);
    $type = trim($data->type);
    $notes = isset($data->notes) ? trim($data->notes) : '';
    
    $query = "INSERT INTO citas (mascota_id, usuario_id, veterinario_id, fecha, hora, tipo, notes, estado) VALUES (:pet_id, :owner_id, :vet_id, :fecha, :hora, :tipo, :notes, 'pendiente')";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(":pet_id", $petId);
    $stmt->bindParam(":owner_id", $ownerId);
    $stmt->bindParam(":vet_id", $vetId);
    $stmt->bindParam(":fecha", $date);
    $stmt->bindParam(":hora", $timeSlot);
    $stmt->bindParam(":tipo", $type);
    $stmt->bindParam(":notes", $notes);
    
    if ($stmt->execute()) {
        $appt_id = $conn->lastInsertId();
        
        // Obtener nombres para retornar objeto completo
        $pet_q = "SELECT nombre FROM mascotas WHERE id = :id";
        $pet_s = $conn->prepare($pet_q);
        $pet_s->execute([":id" => $petId]);
        $pet_name = $pet_s->fetchColumn();
        
        $vet_q = "SELECT nombre FROM veterinarios WHERE id = :id";
        $vet_s = $conn->prepare($vet_q);
        $vet_s->execute([":id" => $vetId]);
        $vet_name = $vet_s->fetchColumn();
        
        http_response_code(201);
        echo json_encode([
            "id" => (string)$appt_id,
            "petId" => (string)$petId,
            "petName" => $pet_name,
            "ownerId" => (string)$ownerId,
            "vetId" => (string)$vetId,
            "vetName" => $vet_name,
            "date" => $date,
            "timeSlot" => $timeSlot,
            "type" => $type,
            "notes" => $notes,
            "status" => "pendiente"
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Error al agendar la cita médica."]);
    }
} else {
    http_block: http_response_code(400);
    echo json_encode(["message" => "Datos de cita incompletos."]);
}
?>
