<?php
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->petId) && !empty($data->userId) && !empty($data->requesterName) && !empty($data->requesterEmail) && !empty($data->requesterPhone)) {
    
    $petId = (int)$data->petId;
    $userId = (int)$data->userId;
    $name = trim($data->requesterName);
    $email = trim($data->requesterEmail);
    $phone = trim($data->requesterPhone);
    $homeType = trim($data->homeType);
    $hasOtherPets = (bool)$data->hasOtherPets ? 1 : 0;
    $fecha = date("Y-m-d");
    
    // Insertar solicitud
    $query = "INSERT INTO solicitudes_adopcion (adopcion_id, usuario_id, nombre_solicitante, email_solicitante, telefono_solicitante, tipo_vivienda, tiene_otras_mascotas, estado, fecha) 
              VALUES (:pet_id, :user_id, :nombre, :email, :tel, :vivienda, :otras, 'pendiente', :fecha)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(":pet_id", $petId);
    $stmt->bindParam(":user_id", $userId);
    $stmt->bindParam(":nombre", $name);
    $stmt->bindParam(":email", $email);
    $stmt->bindParam(":tel", $phone);
    $stmt->bindParam(":vivienda", $homeType);
    $stmt->bindParam(":otras", $hasOtherPets);
    $stmt->bindParam(":fecha", $fecha);
    
    if ($stmt->execute()) {
        $req_id = $conn->lastInsertId();
        
        // Cambiar estado de la mascota a "proceso"
        $up_query = "UPDATE adopciones SET estado = 'proceso' WHERE id = :pet_id";
        $up_stmt = $conn->prepare($up_query);
        $up_stmt->bindParam(":pet_id", $petId);
        $up_stmt->execute();
        
        http_response_code(201);
        echo json_encode([
            "id" => (string)$req_id,
            "petId" => (string)$petId,
            "requesterName" => $name,
            "requesterEmail" => $email,
            "requesterPhone" => $phone,
            "homeType" => $homeType,
            "hasOtherPets" => (bool)$hasOtherPets,
            "status" => "pendiente",
            "date" => $fecha
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Error al registrar la solicitud."]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Datos de solicitud incompletos."]);
}
?>
