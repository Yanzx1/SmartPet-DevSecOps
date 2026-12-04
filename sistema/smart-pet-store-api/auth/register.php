<?php
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->email) && !empty($data->name)) {
    $email = trim($data->email);
    $name = trim($data->name);
    $password = !empty($data->password) ? $data->password : '123456';
    $role = !empty($data->role) ? $data->role : 'customer';
    
    // Verificar si el correo ya existe
    $check_query = "SELECT id FROM usuarios WHERE email = :email";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bindParam(":email", $email);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() > 0) {
        http_response_code(400);
        echo json_encode(["message" => "El correo electrónico ya está registrado."]);
        exit();
    }
    
    // Cifrar la contraseña
    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    
    // Asignar avatar aleatorio de Unsplash
    $avatar_url = "https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150";
    
    // Insertar usuario
    $query = "INSERT INTO usuarios (email, password_hash, nombre, rol, avatar_url, puntos) VALUES (:email, :password_hash, :nombre, :rol, :avatar_url, 100)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(":email", $email);
    $stmt->bindParam(":password_hash", $password_hash);
    $stmt->bindParam(":nombre", $name);
    $stmt->bindParam(":rol", $role);
    $stmt->bindParam(":avatar_url", $avatar_url);
    
    if ($stmt->execute()) {
        $new_id = $conn->lastInsertId();
        http_response_code(201);
        echo json_encode([
            "user" => [
                "id" => $new_id,
                "email" => $email,
                "name" => $name,
                "role" => $role,
                "avatarUrl" => $avatar_url,
                "points" => 100
            ],
            "token" => "mock-jwt-token-" . $role
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Error al registrar el usuario."]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Datos incompletos."]);
}
?>
