<?php
// api/update_password.php

// =================================================================================================
// Endpoint PHP para actualizar la contraseña de un evaluador.
// Requiere la contraseña actual y la nueva contraseña.
// =================================================================================================

header('Content-Type: application/json'); // Indicar que la respuesta será JSON
session_start();

// Verificar autenticación
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado.']);
    exit;
}

// Incluir el archivo de inicialización para la conexión a la base de datos
require_once '../includes/init.php'; // Ajusta la ruta si es necesario

$evaluator_id = $_SESSION['user_id']; // Obtener el ID del evaluador de la sesión

$response = ['success' => false, 'message' => ''];

// Recibir datos JSON de la solicitud POST
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Validar que los datos recibidos no estén vacíos y contengan los campos necesarios
if (empty($data) || !isset($data['current_password']) || !isset($data['new_password']) || !isset($data['confirm_new_password'])) {
    $response['message'] = 'Datos incompletos. Se requieren la contraseña actual y la nueva contraseña.';
    echo json_encode($response);
    $conn->close();
    exit;
}

$current_password = $data['current_password'];
$new_password = $data['new_password'];
$confirm_new_password = $data['confirm_new_password'];

// Validaciones de la nueva contraseña
if (empty($new_password) || strlen($new_password) < 6) { // Ejemplo: mínimo 6 caracteres
    $response['message'] = 'La nueva contraseña debe tener al menos 6 caracteres.';
    echo json_encode($response);
    $conn->close();
    exit;
}

if ($new_password !== $confirm_new_password) {
    $response['message'] = 'La nueva contraseña y su confirmación no coinciden.';
    echo json_encode($response);
    $conn->close();
    exit;
}

try {
    // 1. Obtener la contraseña hasheada actual del evaluador
    $sql_get_password = "SELECT password_hash FROM evaluadores WHERE id_evaluador = ?";
    if ($stmt_get_password = $conn->prepare($sql_get_password)) {
        $stmt_get_password->bind_param("i", $evaluator_id);
        $stmt_get_password->execute();
        $result_get_password = $stmt_get_password->get_result();
        $row = $result_get_password->fetch_assoc();
        $stmt_get_password->close();

        if (!$row) {
            $response['message'] = 'Evaluador no encontrado.';
            echo json_encode($response);
            $conn->close();
            exit;
        }

        $hashed_password_from_db = $row['password_hash'];

        // 2. Verificar la contraseña actual
        if (!password_verify($current_password, $hashed_password_from_db)) {
            $response['message'] = 'La contraseña actual es incorrecta.';
            echo json_encode($response);
            $conn->close();
            exit;
        }

        // 3. Hashear la nueva contraseña
        $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        // 4. Actualizar la contraseña en la base de datos
        $sql_update_password = "UPDATE evaluadores SET password_hash = ? WHERE id_evaluador = ?";
        if ($stmt_update_password = $conn->prepare($sql_update_password)) {
            $stmt_update_password->bind_param("si", $new_hashed_password, $evaluator_id);
            if ($stmt_update_password->execute()) {
                $response['success'] = true;
                $response['message'] = 'Contraseña actualizada exitosamente.';
            } else {
                $response['message'] = 'Error al actualizar la contraseña: ' . $stmt_update_password->error;
            }
            $stmt_update_password->close();
        } else {
            $response['message'] = 'Error al preparar la consulta de actualización de contraseña: ' . $conn->error;
        }

    } else {
        $response['message'] = 'Error al preparar la consulta para obtener contraseña actual: ' . $conn->error;
    }

} catch (Exception $e) {
    $response['message'] = 'Excepción al cambiar la contraseña: ' . $e->getMessage();
}

$conn->close(); // Cerrar la conexión a la base de datos
echo json_encode($response);
?>
