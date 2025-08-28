<?php
// api/create_agent.php

// =================================================================================================
// Endpoint PHP para crear un nuevo agente en la base de datos.
// Recibe el ID del agente, el nombre del agente y su estado inicial.
// =================================================================================================

header('Content-Type: application/json'); // Indicar que la respuesta será JSON
session_start();

// Verificar autenticación. Solo usuarios logueados pueden registrar agentes.
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    echo json_encode(['success' => false, 'message' => 'No autorizado.']);
    exit;
}

// Incluir el archivo de inicialización para la conexión a la base de datos
require_once '../includes/init.php'; // Ajusta la ruta si es necesario

// $conn ya está disponible aquí gracias a require_once 'init.php';

$response = ['success' => false, 'message' => ''];

// Recibir datos JSON de la solicitud POST
// Usamos file_get_contents('php://input') para solicitudes AJAX con Content-Type: application/json
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Validar que los datos recibidos no estén vacíos y contengan los campos necesarios
if (empty($data) || !isset($data['id_agente']) || !isset($data['nombre_agente']) || !isset($data['estado'])) {
    $response['message'] = 'Datos incompletos. Se requiere ID, nombre y estado del agente.';
    echo json_encode($response);
    $conn->close();
    exit;
}

$id_agente = trim($data['id_agente']);
$nombre_agente = trim($data['nombre_agente']);
$estado = trim($data['estado']); // Capturar el estado

// Validaciones adicionales
if (!filter_var($id_agente, FILTER_VALIDATE_INT) || $id_agente <= 0) {
    $response['message'] = 'El ID del agente no puede estar vacío y debe ser un número entero positivo.';
    echo json_encode($response);
    $conn->close();
    exit;
}

if (empty($nombre_agente)) {
    $response['message'] = 'El nombre del agente no puede estar vacío.';
    echo json_encode($response);
    $conn->close();
    exit;
}

if (!in_array($estado, ['activo', 'inactivo'])) {
    $response['message'] = 'Estado inválido. Debe ser "activo" o "inactivo".';
    echo json_encode($response);
    $conn->close();
    exit;
}

try {
    // Primero, verificar si el ID del agente ya existe
    $sql_check = "SELECT COUNT(*) FROM agentes WHERE id_agente = ?";
    if ($stmt_check = $conn->prepare($sql_check)) {
        $stmt_check->bind_param("i", $id_agente);
        $stmt_check->execute();
        $stmt_check->bind_result($count);
        $stmt_check->fetch();
        $stmt_check->close();

        if ($count > 0) {
            $response['message'] = 'El ID de agente ya existe. Por favor, elige otro.';
            echo json_encode($response);
            $conn->close();
            exit;
        }
    } else {
        $response['message'] = 'Error al preparar la verificación de ID: ' . $conn->error;
        echo json_encode($response);
        $conn->close();
        exit;
    }

    // Preparar la consulta SQL para insertar el nuevo agente, incluyendo el estado
    $sql_insert = "INSERT INTO agentes (id_agente, nombre_agente, estado) VALUES (?, ?, ?)";

    if ($stmt = $conn->prepare($sql_insert)) {
        // Vincular parámetros: 'i' para integer (id_agente), 's' para string (nombre_agente), 's' para string (estado)
        $stmt->bind_param("iss", $id_agente, $nombre_agente, $estado);

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Agente registrado exitosamente.';
            // Devolver los datos del agente recién creado para añadirlo a la tabla en el frontend
            $response['agent'] = [
                'id_agente' => $id_agente,
                'nombre_agente' => $nombre_agente,
                'fecha_registro' => date('Y-m-d H:i:s'), // Simula la fecha de registro
                'estado' => $estado // Devolver el estado que se acaba de insertar
            ];
        } else {
            $response['message'] = 'Error al registrar el agente: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $response['message'] = 'Error al preparar la consulta de inserción: ' . $conn->error;
    }
} catch (Exception $e) {
    $response['message'] = 'Excepción al registrar agente: ' . $e->getMessage();
}

$conn->close(); // Cerrar la conexión a la base de datos
echo json_encode($response);
?>