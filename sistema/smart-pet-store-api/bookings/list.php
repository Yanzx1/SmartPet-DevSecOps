<?php
require_once '../config/database.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'vets') {
    // Listar veterinarios con sus horarios
    $query = "SELECT id, nombre, especialidad, imagen_url, rating FROM veterinarios";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $vets = [];
    
    while ($row = $stmt->fetch()) {
        $vet_id = $row['id'];
        
        // Obtener horarios
        $h_query = "SELECT hora FROM horarios_veterinarios WHERE veterinario_id = :vet_id";
        $h_stmt = $conn->prepare($h_query);
        $h_stmt->bindParam(":vet_id", $vet_id);
        $h_stmt->execute();
        $hours = $h_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $vets[] = [
            "id" => (string)$row['id'],
            "name" => $row['nombre'],
            "specialty" => $row['especialidad'],
            "imageUrl" => $row['imagen_url'],
            "rating" => (float)$row['rating'],
            "availableHours" => $hours
        ];
    }
    
    http_response_code(200);
    echo json_encode($vets);
    exit();
}

// Listar citas médicas
$vet_id = isset($_GET['vetId']) ? $_GET['vetId'] : '';
$owner_id = isset($_GET['ownerId']) ? $_GET['ownerId'] : '';

$query = "SELECT c.id, c.mascota_id, m.nombre as pet_name, c.usuario_id, u.nombre as owner_name, u.email as owner_email, 
                 c.veterinario_id, v.nombre as vet_name, c.fecha, c.hora, c.tipo, c.notas, c.estado, c.diagnostico, c.receta 
          FROM citas c
          JOIN mascotas m ON c.mascota_id = m.id
          JOIN usuarios u ON c.usuario_id = u.id
          JOIN veterinarios v ON c.veterinario_id = v.id 
          WHERE 1=1";

if (!empty($vet_id)) {
    $query .= " AND c.veterinario_id = :vet_id";
}
if (!empty($owner_id)) {
    $query .= " AND c.usuario_id = :owner_id";
}

$query .= " ORDER BY c.fecha DESC, c.hora ASC";

$stmt = $conn->prepare($query);

if (!empty($vet_id)) {
    $stmt->bindParam(":vet_id", $vet_id);
}
if (!empty($owner_id)) {
    $stmt->bindParam(":owner_id", $owner_id);
}

$stmt->execute();
$appointments = [];

while ($row = $stmt->fetch()) {
    $appointments[] = [
        "id" => (string)$row['id'],
        "petId" => (string)$row['mascota_id'],
        "petName" => $row['pet_name'],
        "ownerId" => (string)$row['usuario_id'],
        "ownerName" => $row['owner_name'],
        "ownerEmail" => $row['owner_email'],
        "vetId" => (string)$row['veterinario_id'],
        "vetName" => $row['vet_name'],
        "date" => $row['fecha'],
        "timeSlot" => $row['hora'],
        "type" => $row['tipo'],
        "notes" => $row['notas'],
        "status" => $row['estado'],
        "diagnosis" => $row['diagnostico'],
        "prescription" => $row['receta']
    ];
}

http_response_code(200);
echo json_encode($appointments);
?>
