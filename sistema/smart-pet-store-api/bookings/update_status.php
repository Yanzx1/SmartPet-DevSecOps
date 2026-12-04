<?php
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->id) && !empty($data->status)) {
    
    $id = (int)$data->id;
    $status = trim($data->status);
    
    if ($status === 'finalizada' && !empty($data->diagnosis) && !empty($data->prescription)) {
        // Completar cita con diagnóstico y receta
        $diagnosis = trim($data->diagnosis);
        $prescription = trim($data->prescription);
        
        $query = "UPDATE citas SET estado = 'finalizada', diagnostico = :diag, receta = :rec WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(":diag", $diagnosis);
        $stmt->bindParam(":rec", $prescription);
        $stmt->bindParam(":id", $id);
        
        if ($stmt->execute()) {
            // Obtener los detalles de la cita para insertar en el historial médico
            $appt_q = "SELECT c.mascota_id, c.fecha, c.tipo, c.notas, v.nombre as vet_name FROM citas c JOIN veterinarios v ON c.veterinario_id = v.id WHERE c.id = :id";
            $appt_s = $conn->prepare($appt_q);
            $appt_s->execute([":id" => $id]);
            $appt = $appt_s->fetch();
            
            if ($appt) {
                // Registrar en historial_medico
                $his_q = "INSERT INTO historial_medico (mascota_id, fecha, diagnostico, tratamiento, notas, veterinario_nombre) VALUES (:mascota_id, :fecha, :diag, :trata, :notas, :vet_name)";
                $his_s = $conn->prepare($his_q);
                
                $diag_txt = "[Consulta " . strtoupper($appt['tipo']) . "] " . $diagnosis;
                $trata_txt = $prescription;
                $notas_txt = "Cita completada. Notas: " . $appt['notas'];
                
                $his_s->bindParam(":mascota_id", $appt['mascota_id']);
                $his_s->bindParam(":fecha", $appt['fecha']);
                $his_s->bindParam(":diag", $diag_txt);
                $his_s->bindParam(":trata", $trata_txt);
                $his_s->bindParam(":notas", $notas_txt);
                $his_s->bindParam(":vet_name", $appt['vet_name']);
                $his_s->execute();
                
                // Si la cita es de tipo vacunación, marcar una vacuna pendiente de la mascota como completada
                if ($appt['tipo'] === 'vacunacion') {
                    // Buscar vacuna pendiente
                    $vac_q = "SELECT id FROM vacunas WHERE mascota_id = :mascota_id AND estado = 'pendiente' LIMIT 1";
                    $vac_s = $conn->prepare($vac_q);
                    $vac_s->execute([":mascota_id" => $appt['mascota_id']]);
                    $vac_id = $vac_s->fetchColumn();
                    
                    if ($vac_id) {
                        $next_year = date('Y-m-d', strtotime('+1 year', strtotime($appt['fecha'])));
                        $up_vac_q = "UPDATE vacunas SET estado = 'completada', fecha_administrada = :fecha, fecha_proxima = :proxima, veterinario_nombre = :vet WHERE id = :vac_id";
                        $up_vac_s = $conn->prepare($up_vac_q);
                        $up_vac_s->execute([
                            ":fecha" => $appt['fecha'],
                            ":proxima" => $next_year,
                            ":vet" => $appt['vet_name'],
                            ":vac_id" => $vac_id
                        ]);
                    }
                }
            }
            
            http_response_code(200);
            echo json_encode(["message" => "Cita finalizada, diagnóstico guardado e historial de mascota actualizado."]);
        } else {
            http_response_code(500);
            echo json_encode(["message" => "Error al finalizar la cita."]);
        }
    } else {
        // Actualizar estado (confirmada, cancelada, etc.)
        $query = "UPDATE citas SET estado = :status WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":id", $id);
        
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(["message" => "Estado de cita actualizado a " . $status]);
        } else {
            http_response_code(500);
            echo json_encode(["message" => "Error al actualizar estado."]);
        }
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Datos incompletos."]);
}
?>
