<?php
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$user_id = isset($data['userId']) ? intval($data['userId']) : 0;
$points_delta = isset($data['pointsDelta']) ? intval($data['pointsDelta']) : 0;
$absolute_points = isset($data['absolutePoints']) ? intval($data['absolutePoints']) : null;

if ($user_id <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "ID de usuario inválido."]);
    exit();
}

try {
    if ($absolute_points !== null) {
        $query = "UPDATE usuarios SET puntos = GREATEST(0, :pts) WHERE id = :uid";
        $stmt = $conn->prepare($query);
        $stmt->execute([':pts' => $absolute_points, ':uid' => $user_id]);
    } else {
        $query = "UPDATE usuarios SET puntos = GREATEST(0, puntos + :delta) WHERE id = :uid";
        $stmt = $conn->prepare($query);
        $stmt->execute([':delta' => $points_delta, ':uid' => $user_id]);
    }

    // Consultar puntos actualizados
    $stmt_get = $conn->prepare("SELECT puntos FROM usuarios WHERE id = :uid");
    $stmt_get->execute([':uid' => $user_id]);
    $new_points = $stmt_get->fetchColumn();

    http_response_code(200);
    echo json_encode([
        "success" => true,
        "newPoints" => (int)$new_points
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error al actualizar puntos: " . $e->getMessage()]);
}
?>
