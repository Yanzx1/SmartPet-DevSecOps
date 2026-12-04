<?php
require_once '../config/database.php';

$user_id = isset($_GET['userId']) ? $_GET['userId'] : '';

if (empty($user_id)) {
    http_response_code(400);
    echo json_encode(["message" => "El parámetro userId es requerido."]);
    exit();
}

$query = "SELECT id, nombre, tipo, raza, edad, peso, imagen_url, usuario_id FROM mascotas WHERE usuario_id = :user_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(":user_id", $user_id);
$stmt->execute();
$pets = [];

while ($row = $stmt->fetch()) {
    $pet_id = $row['id'];
    
    // Obtener vacunas
    $vac_query = "SELECT id, nombre, fecha_administrada as dateAdministered, fecha_proxima as nextDueDate, veterinario_nombre as veterinarianName, estado FROM vacunas WHERE mascota_id = :pet_id";
    $vac_stmt = $conn->prepare($vac_query);
    $vac_stmt->bindParam(":pet_id", $pet_id);
    $vac_stmt->execute();
    $vaccines = $vac_stmt->fetchAll();
    
    // Obtener historial médico
    $his_query = "SELECT id, fecha as date, diagnostico as diagnosis, tratamiento as treatment, notas, veterinario_nombre as veterinarianName FROM historial_medico WHERE mascota_id = :pet_id ORDER BY id DESC";
    $his_stmt = $conn->prepare($his_query);
    $his_stmt->bindParam(":pet_id", $pet_id);
    $his_stmt->execute();
    $history = [];
    
    while ($his_row = $his_stmt->fetch()) {
        $his_id = $his_row['id'];
        
        // Obtener adjuntos
        $adj_query = "SELECT nombre_archivo as name, url_archivo as url FROM adjuntos_historial WHERE historial_id = :his_id";
        $adj_stmt = $conn->prepare($adj_query);
        $adj_stmt->bindParam(":his_id", $his_id);
        $adj_stmt->execute();
        $attachments = $adj_stmt->fetchAll();
        
        $his_row['attachments'] = $attachments;
        $history[] = $his_row;
    }
    
    $pets[] = [
        "id" => (string)$row['id'],
        "name" => $row['nombre'],
        "type" => $row['tipo'],
        "breed" => $row['raza'],
        "age" => $row['edad'],
        "weight" => (float)$row['peso'],
        "imageUrl" => $row['imagen_url'],
        "ownerId" => (string)$row['usuario_id'],
        "vaccines" => $vaccines,
        "medicalHistory" => $history
    ];
}

http_response_code(200);
echo json_encode($pets);
?>
