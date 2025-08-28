<?php
// api/get_evaluator_data.php

// =================================================================================================
// Endpoint PHP para obtener la información del evaluador y sus estadísticas de evaluaciones.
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

$response = [
    'success' => false,
    'message' => '',
    'evaluator_info' => null,
    'stats' => [
        'total_evaluations' => 0,
        'monthly_evaluations' => 0,
        'weekly_evaluations' => 0
    ]
];

try {
    // 1. Obtener información básica del evaluador (nombre, rol)
    $sql_evaluator = "SELECT nombre_evaluador, rol FROM evaluadores WHERE id_evaluador = ?";
    if ($stmt_evaluator = $conn->prepare($sql_evaluator)) {
        $stmt_evaluator->bind_param("i", $evaluator_id);
        $stmt_evaluator->execute();
        $result_evaluator = $stmt_evaluator->get_result();
        if ($evaluator_info = $result_evaluator->fetch_assoc()) {
            $response['evaluator_info'] = $evaluator_info;
        } else {
            $response['message'] = 'Información del evaluador no encontrada.';
            echo json_encode($response);
            $stmt_evaluator->close();
            $conn->close();
            exit;
        }
        $stmt_evaluator->close();
    } else {
        $response['message'] = 'Error al preparar la consulta del evaluador: ' . $conn->error;
        echo json_encode($response);
        $conn->close();
        exit;
    }

    // 2. Obtener estadísticas de evaluaciones
    // Total de evaluaciones
    $sql_total = "SELECT COUNT(ID_Evaluacion) AS total FROM evaluaciones WHERE Evaluador_ID = ?";
    if ($stmt_total = $conn->prepare($sql_total)) {
        $stmt_total->bind_param("i", $evaluator_id);
        $stmt_total->execute();
        $result_total = $stmt_total->get_result();
        $row_total = $result_total->fetch_assoc();
        $response['stats']['total_evaluations'] = $row_total['total'];
        $stmt_total->close();
    } else {
        error_log("Error al preparar consulta de total de evaluaciones: " . $conn->error);
    }

    // Evaluaciones mensuales
    // Nota: CURDATE() obtiene la fecha actual del servidor. MONTH() y YEAR() extraen el mes y año.
    $sql_monthly = "SELECT COUNT(ID_Evaluacion) AS monthly FROM evaluaciones WHERE Evaluador_ID = ? AND MONTH(Fecha_evaluacion) = MONTH(CURDATE()) AND YEAR(Fecha_evaluacion) = YEAR(CURDATE())";
    if ($stmt_monthly = $conn->prepare($sql_monthly)) {
        $stmt_monthly->bind_param("i", $evaluator_id);
        $stmt_monthly->execute();
        $result_monthly = $stmt_monthly->get_result();
        $row_monthly = $result_monthly->fetch_assoc();
        $response['stats']['monthly_evaluations'] = $row_monthly['monthly'];
        $stmt_monthly->close();
    } else {
        error_log("Error al preparar consulta de evaluaciones mensuales: " . $conn->error);
    }

    // Evaluaciones semanales
    // Nota: WEEK(CURDATE()) obtiene el número de semana del año actual.
    $sql_weekly = "SELECT COUNT(ID_Evaluacion) AS weekly FROM evaluaciones WHERE Evaluador_ID = ? AND WEEK(Fecha_evaluacion, 1) = WEEK(CURDATE(), 1) AND YEAR(Fecha_evaluacion) = YEAR(CURDATE())";
    // WEEK(date, 1) usa el modo 1: Lunes como primer día de la semana (1-53)
    if ($stmt_weekly = $conn->prepare($sql_weekly)) {
        $stmt_weekly->bind_param("i", $evaluator_id);
        $stmt_weekly->execute();
        $result_weekly = $stmt_weekly->get_result();
        $row_weekly = $result_weekly->fetch_assoc();
        $response['stats']['weekly_evaluations'] = $row_weekly['weekly'];
        $stmt_weekly->close();
    } else {
        error_log("Error al preparar consulta de evaluaciones semanales: " . $conn->error);
    }

    $response['success'] = true;

} catch (Exception $e) {
    $response['message'] = 'Excepción al obtener datos del evaluador: ' . $e->getMessage();
}

$conn->close(); // Cerrar la conexión a la base de datos
echo json_encode($response);
?>
