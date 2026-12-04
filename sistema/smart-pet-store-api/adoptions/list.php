<?php
require_once '../config/database.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'requests') {
    // Listar solicitudes de adopción (opcionalmente filtrado por usuario)
    $user_id = isset($_GET['userId']) ? $_GET['userId'] : '';
    
    $query = "SELECT s.id, s.adopcion_id, a.nombre as pet_name, a.imagen_url as pet_image, s.usuario_id, 
                     s.nombre_solicitante, s.email_solicitante, s.telefono_solicitante, s.tipo_vivienda, 
                     s.tiene_otras_mascotas, s.estado, s.fecha 
              FROM solicitudes_adopcion s
              JOIN adopciones a ON s.adopcion_id = a.id";
              
    if (!empty($user_id)) {
        $query .= " WHERE s.usuario_id = :user_id";
    }
    
    $query .= " ORDER BY s.fecha DESC";
    
    $stmt = $conn->prepare($query);
    if (!empty($user_id)) {
        $stmt->bindParam(":user_id", $user_id);
    }
    
    $stmt->execute();
    $requests = [];
    
    while ($row = $stmt->fetch()) {
        $requests[] = [
            "id" => (string)$row['id'],
            "petId" => (string)$row['adopcion_id'],
            "petName" => $row['pet_name'],
            "petImageUrl" => $row['pet_image'],
            "requesterName" => $row['nombre_solicitante'],
            "requesterEmail" => $row['email_solicitante'],
            "requesterPhone" => $row['telefono_solicitante'],
            "homeType" => $row['tipo_vivienda'],
            "hasOtherPets" => (bool)$row['tiene_otras_mascotas'],
            "status" => $row['estado'],
            "date" => $row['fecha']
        ];
    }
    
    http_response_code(200);
    echo json_encode($requests);
    exit();
}

// Listar mascotas en adopción
$type = isset($_GET['type']) ? $_GET['type'] : 'todos';
$gender = isset($_GET['gender']) ? $_GET['gender'] : 'todos';

$query = "SELECT id, nombre, tipo, raza, edad, genero, descripcion, imagen_url, estado, temperamento, salud_estado FROM adopciones WHERE 1=1";

if ($type !== 'todos') {
    $query .= " AND tipo = :tipo";
}
if ($gender !== 'todos') {
    $query .= " AND genero = :gender";
}

$stmt = $conn->prepare($query);

if ($type !== 'todos') {
    $stmt->bindParam(":tipo", $type);
}
if ($gender !== 'todos') {
    $stmt->bindParam(":gender", $gender);
}

$stmt->execute();
$pets = [];

while ($row = $stmt->fetch()) {
    $pet_id = $row['id'];
    
    // Obtener galería de fotos
    $gal_q = "SELECT imagen_url FROM galeria_adopciones WHERE adopcion_id = :pet_id";
    $gal_s = $conn->prepare($gal_q);
    $gal_s->execute([":pet_id" => $pet_id]);
    $gallery = $gal_s->fetchAll(PDO::FETCH_COLUMN);
    
    // Convertir temperamento a array
    $traits = array_map('trim', explode(',', $row['temperamento']));
    
    $pets[] = [
        "id" => (string)$row['id'],
        "name" => $row['nombre'],
        "type" => $row['tipo'],
        "breed" => $row['raza'],
        "age" => $row['edad'],
        "gender" => $row['genero'],
        "description" => $row['descripcion'],
        "imageUrl" => $row['imagen_url'],
        "galleryUrls" => $gallery,
        "status" => $row['estado'],
        "traits" => $traits,
        "healthStatus" => $row['salud_estado']
    ];
}

http_response_code(200);
echo json_encode($pets);
?>
