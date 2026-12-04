<?php
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->name) && !empty($data->type) && !empty($data->breed) && !empty($data->ownerId)) {
    
    $name = trim($data->name);
    $type = trim($data->type);
    $breed = trim($data->breed);
    $age = trim($data->age);
    $weight = (float)$data->weight;
    $imageUrl = trim($data->imageUrl);
    $ownerId = (int)$data->ownerId;
    
    // Insertar mascota
    $query = "INSERT INTO mascotas (nombre, tipo, raza, edad, peso, imagen_url, usuario_id) VALUES (:nombre, :tipo, :raza, :edad, :peso, :imagen_url, :usuario_id)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(":nombre", $name);
    $stmt->bindParam(":tipo", $type);
    $stmt->bindParam(":raza", $breed);
    $stmt->bindParam(":edad", $age);
    $stmt->bindParam(":peso", $weight);
    $stmt->bindParam(":imagen_url", $imageUrl);
    $stmt->bindParam(":usuario_id", $ownerId);
    
    if ($stmt->execute()) {
        $pet_id = $conn->lastInsertId();
        
        // Crear vacunas iniciales pendientes (equivalente a la lógica mock del frontend)
        $vac_query = "INSERT INTO vacunas (mascota_id, nombre, fecha_administrada, fecha_proxima, veterinario_nombre, estado) VALUES 
        (:pet_id, 'Rabia', 'Pendiente', 'Por Programar', '-', 'pendiente'),
        (:pet_id, 'Desparasitación', 'Pendiente', 'Por Programar', '-', 'pendiente')";
        $vac_stmt = $conn->prepare($vac_query);
        $vac_stmt->bindParam(":pet_id", $pet_id);
        $vac_stmt->execute();
        
        // Obtener objeto completo para retornar
        $pet = [
            "id" => (string)$pet_id,
            "name" => $name,
            "type" => $type,
            "breed" => $breed,
            "age" => $age,
            "weight" => $weight,
            "imageUrl" => $imageUrl,
            "ownerId" => (string)$ownerId,
            "vaccines" => [
                ["id" => "1", "nombre" => "Rabia", "dateAdministered" => "Pendiente", "nextDueDate" => "Por Programar", "veterinarianName" => "-", "estado" => "pendiente"],
                ["id" => "2", "nombre" => "Desparasitación", "dateAdministered" => "Pendiente", "nextDueDate" => "Por Programar", "veterinarianName" => "-", "estado" => "pendiente"]
            ],
            "medicalHistory" => []
        ];
        
        http_response_code(201);
        echo json_encode($pet);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Error al registrar la mascota."]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Datos de mascota incompletos."]);
}
?>
