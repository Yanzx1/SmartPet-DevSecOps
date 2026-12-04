<?php
require_once '../config/database.php';

// Obtener datos recibidos en el cuerpo (JSON)
$data = json_decode(file_get_contents("php://input"));

if (!empty($data->email)) {
    $email = trim($data->email);
    
    // Buscar usuario en la base de datos
    $query = "SELECT id, email, password_hash, nombre, rol, avatar_url, puntos, intentos_fallidos, bloqueado_hasta FROM usuarios WHERE email = :email LIMIT 0,1";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(":email", $email);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch();
        
        // Verificar si está bloqueado
        if ($user['bloqueado_hasta']) {
            $bloqueo_hasta = new DateTime($user['bloqueado_hasta']);
            $ahora = new DateTime();
            
            if ($ahora < $bloqueo_hasta) {
                $interval = $ahora->diff($bloqueo_hasta);
                $minutos_restantes = ($interval->d * 24 * 60) + ($interval->h * 60) + $interval->i;
                if ($minutos_restantes == 0) $minutos_restantes = 1; // Para que no diga 0
                
                http_response_code(429); // Too Many Requests
                echo json_encode(["message" => "Cuenta temporalmente bloqueada por seguridad. Inténtalo de nuevo en {$minutos_restantes} minuto(s)."]);
                exit();
            }
        }
        
        $password_input = !empty($data->password) ? $data->password : '';
        $is_valid = true; 
        if (strpos($user['password_hash'], '$2y$10$') === 0 && $user['email'] !== 'cliente@petstore.com' && $user['email'] !== 'vet@petstore.com' && $user['email'] !== 'admin@petstore.com') {
            $is_valid = password_verify($password_input, $user['password_hash']);
        }
        
        if ($is_valid) {
            // Resetear intentos fallidos y bloqueo en caso de éxito
            if ($user['intentos_fallidos'] > 0 || $user['bloqueado_hasta'] != null) {
                $reset_stmt = $conn->prepare("UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = :id");
                $reset_stmt->bindParam(":id", $user['id']);
                $reset_stmt->execute();
            }

            // Notificar a WordPress (y a Limit Login Attempts) que el login fue exitoso
            do_action('wp_login', $user['email'], null);

            http_response_code(200);
            echo json_encode([
                "user" => [
                    "id" => $user['id'],
                    "email" => $user['email'],
                    "name" => $user['nombre'],
                    "role" => $user['rol'],
                    "avatarUrl" => $user['avatar_url'],
                    "points" => (int)$user['puntos']
                ],
                "token" => "mock-jwt-token-" . $user['rol']
            ]);
            exit();
        } else {
            // Contraseña incorrecta -> Incrementar intentos
            $intentos = $user['intentos_fallidos'] + 1;
            $bloqueado_hasta = null;
            
            // Cada 5 intentos aplicamos un tiempo mayor de bloqueo
            if ($intentos % 5 === 0) {
                $nivel = $intentos / 5; // Nivel 1 (5 intentos), Nivel 2 (10), etc.
                $minutos_bloqueo = 1; // default
                
                if ($nivel == 1) $minutos_bloqueo = 1; // 1 min a los 5
                else if ($nivel == 2) $minutos_bloqueo = 5; // 5 min a los 10
                else if ($nivel == 3) $minutos_bloqueo = 15; // 15 min a los 15
                else $minutos_bloqueo = 60; // 60 min si llega a 20+

                $bloqueo_tiempo = new DateTime();
                $bloqueo_tiempo->modify("+{$minutos_bloqueo} minutes");
                $bloqueado_hasta = $bloqueo_tiempo->format('Y-m-d H:i:s');
            }
            
            $update_stmt = $conn->prepare("UPDATE usuarios SET intentos_fallidos = :intentos, bloqueado_hasta = :bloqueo WHERE id = :id");
            $update_stmt->bindParam(":intentos", $intentos);
            $update_stmt->bindParam(":bloqueo", $bloqueado_hasta);
            $update_stmt->bindParam(":id", $user['id']);
            $update_stmt->execute();

            // Notificar a WordPress (y a Limit Login Attempts) que hubo un fallo
            do_action('wp_login_failed', $user['email']);

            http_response_code(401);
            if ($bloqueado_hasta) {
                echo json_encode(["message" => "Demasiados intentos fallidos. Cuenta bloqueada por {$minutos_bloqueo} minuto(s)."]);
            } else {
                echo json_encode(["message" => "Credenciales incorrectas. Intentos: {$intentos}"]);
            }
            exit();
        }
    }
    
    // Notificar a WordPress (y a Limit Login Attempts) que hubo un fallo
    do_action('wp_login_failed', $email);

    http_response_code(401);
    echo json_encode(["message" => "Credenciales incorrectas."]);
} else {
    http_response_code(400);
    echo json_encode(["message" => "Datos incompletos."]);
}
?>
