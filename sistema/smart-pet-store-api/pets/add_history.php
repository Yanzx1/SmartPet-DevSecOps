<?php
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->petId) && !empty($data->diagnosis) && !empty($data->treatment) && !empty($data->veterinarianName)) {
    
    $petId = (int)$data->petId;
    $fecha = date("Y-m-d");
    $diagnosis = trim($data->diagnosis);
    $treatment = trim($data->treatment);
    $notes = isset($data->notes) ? trim($data->notes) : '';
    $vetName = trim($data->veterinarianName);
    
    $query = "INSERT INTO historial_medico (mascota_id, fecha, diagnostico, tratamiento, notas, veterinario_nombre) VALUES (:pet_id, :fecha, :diagnostico, :tratamiento, :notas, :vet_name)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(":pet_id", $petId);
    $stmt->bindParam(":fecha", $fecha);
    $stmt->bindParam(":diagnostico", $diagnosis);
    $stmt->bindParam(":tratamiento", $treatment);
    $stmt->bindParam(":notas", $notes);
    $stmt->bindParam(":vet_name", $vetName);
    
    if ($stmt->execute()) {
        $record_id = $conn->lastInsertId();
        
        http_response_code(201);
        echo json_encode([
            "id" => (string)$record_id,
            "date" => $fecha,
            "diagnosis" => $diagnosis,
            "treatment" => $treatment,
            "notes" => $notes,
            "veterinarianName" => $vetName,
            "attachments" => []
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Error al agregar el historial médico."]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Datos de consulta incompletos."]);
}
?>
