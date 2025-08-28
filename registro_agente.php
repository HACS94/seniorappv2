<!DOCTYPE html>
<?php require_once 'includes/init.php'; ?>
<?php



// Inicia sesión y verifica si el usuario está autenticado







// Crear la conexión a la base de datos

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);



// Verificar la conexión

if ($conn->connect_error) {

    die("Error de conexión a la base de datos: " . $conn->connect_error);

}

$conn->set_charset("utf8mb4");



$message = ''; // Para almacenar mensajes de éxito o error

$message_type = ''; // 'success' o 'danger' para estilos Bootstrap



// Procesar el formulario si se ha enviado

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id_agente = trim($_POST['id_agente'] ?? '');

    $nombre_agente = trim($_POST['nombre_agente'] ?? '');



    // Validar que ambos campos no estén vacíos

    if (empty($id_agente)) {

        $message = "El ID del agente no puede estar vacío.";

        $message_type = "danger";

    } elseif (!is_numeric($id_agente) || $id_agente <= 0) {

        $message = "El ID del agente debe ser un número positivo.";

        $message_type = "danger";

    } elseif (empty($nombre_agente)) {

        $message = "El nombre del agente no puede estar vacío.";

        $message_type = "danger";

    } else {

        // Primero, verificar si el ID del agente ya existe

        $sql_check_id = "SELECT id_agente FROM agentes WHERE id_agente = ?";

        if ($stmt_check = $conn->prepare($sql_check_id)) {

            $stmt_check->bind_param("i", $id_agente);

            $stmt_check->execute();

            $stmt_check->store_result();



            if ($stmt_check->num_rows > 0) {

                $message = "El ID de agente " . htmlspecialchars($id_agente) . " ya existe. Por favor, elige otro ID.";

                $message_type = "danger";

            } else {

                // Si el ID no existe, proceder con la inserción

                $sql_insert = "INSERT INTO agentes (id_agente, nombre_agente) VALUES (?, ?)";



                if ($stmt_insert = $conn->prepare($sql_insert)) {

                    // Vincular parámetros

                    // "is" significa integer y string

                    $stmt_insert->bind_param("is", $id_agente, $nombre_agente);



                    // Intentar ejecutar la sentencia preparada

                    if ($stmt_insert->execute()) {

                        $message = "Agente " . htmlspecialchars($nombre_agente) . " (ID: " . htmlspecialchars($id_agente) . ") registrado exitosamente.";

                        $message_type = "success";

                    } else {

                        // Error específico de la base de datos

                        $message = "Error al registrar el agente: " . $stmt_insert->error;

                        $message_type = "danger";

                    }

                    $stmt_insert->close();

                } else {

                    $message = "Error en la preparación de la consulta de inserción: " . $conn->error;

                    $message_type = "danger";

                }

            }

            $stmt_check->close();

        } else {

            $message = "Error en la preparación de la consulta de verificación de ID: " . $conn->error;

            $message_type = "danger";

        }

    }

}



// Cerrar la conexión (se cerrará automáticamente al final del script, pero es buena práctica explícitamente)

$conn->close();



?>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrar Agente - Seniorapp</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/bootstrap.min.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="stylesheet" href="css/style.css">

</head>

<body>



    <div class="d-flex" id="wrapper">

       <div class="bg-dark border-right d-flex flex-column" id="sidebar-wrapper">

            <div class="sidebar-header p-3 d-flex justify-content-between align-items-center">

                <span class="sidebar-brand text-white">

                    <span class="sidebar-text">Seniorapp</span>

                </span>

                <button class="btn btn-link text-white d-none d-md-block" id="sidebar-toggle-desktop">

                    <i class="fas fa-bars"></i>

                </button>

                <button class="btn btn-link text-white d-md-none" id="sidebar-close-mobile">

                    <i class="fas fa-times"></i>

                </button>

            </div>

            <div class="list-group list-group-flush flex-grow-1">

                <a href="index.php" class="list-group-item list-group-item-action bg-dark text-white active">

                    <i class="fas fa-home me-2"></i> <span class="sidebar-text">Inicio</span>

                </a>

                <a href="registro_evaluacion.php" class="list-group-item list-group-item-action bg-dark text-white">

                    <i class="fas fa-edit me-2"></i> <span class="sidebar-text">Registrar Evaluación</span>

                </a>

                <a href="registro_agente.php" class="list-group-item list-group-item-action bg-dark text-white">

                    <i class="fas fa-user-plus me-2"></i> <span class="sidebar-text">Registrar Agente</span>

                </a>

                <a href="lista_agentes.php" class="list-group-item list-group-item-action bg-dark text-white">

                    <i class="fas fa-users me-2"></i> <span class="sidebar-text">Lista de Agentes</span>

                </a>

                <a href="analisis_evaluaciones.php" class="list-group-item list-group-item-action bg-dark text-white">

                   <i class="fas fa-line-chart"></i><span class="sidebar-text">Análisis</span>

                </a>

                <a href="evaluaciones_personales.php" class="list-group-item list-group-item-action bg-dark text-white">

                   <i class="fas fa-line-chart"></i><span class="sidebar-text">Análisis individual</span>

                </a>

            </div>

            <div class="sidebar-footer mt-auto p-3">

                <a class="list-group-item list-group-item-action bg-dark text-white" href="#">

                    <i class="fas fa-user-circle me-2"></i> <span class="sidebar-text">Hola, <?php echo htmlspecialchars($_SESSION['nombre_evaluador'] ?? 'Evaluador'); ?></span>

                </a>

                <a class="list-group-item list-group-item-action bg-dark text-white" href="logout.php">

                    <i class="fas fa-sign-out-alt me-2"></i> <span class="sidebar-text">Salir</span>

                </a>

            </div>

        </div>

        <div id="page-content-wrapper">

            <nav class="navbar navbar-expand-lg navbar-dark border-bottom">

                <div class="container-fluid">

                    <button class="btn btn-dark d-md-none" id="sidebar-toggle-mobile">

                        <i class="fas fa-bars"></i>

                    </button>



                    <a class="navbar-brand d-none d-md-block" href="#"></a> 

                </div>

            </nav>



            <div class="container-fluid p-4">

                <h1>Registrar Nuevo Agente</h1>

                <p>Usa el siguiente formulario para añadir un nuevo agente al sistema.</p>



                <?php if (!empty($message)): ?>

                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">

                        <?php echo htmlspecialchars($message); ?>

                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>

                    </div>

                <?php endif; ?>



                <div class="card bg-dark text-white shadow-sm mt-4">

                    <div class="card-header">

                        <h5 class="mb-0">Datos del Agente</h5>

                    </div>

                    <div class="card-body">

                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">

                            <div class="mb-3">

                                <label for="id_agente" class="form-label">ID del Agente:</label>

                                <input type="number" class="form-control bg-secondary text-white border-secondary" id="id_agente" name="id_agente" required placeholder="Ej: 1001" min="1">

                            </div>

                            <div class="mb-3">

                                <label for="nombre_agente" class="form-label">Nombre del Agente:</label>

                                <input type="text" class="form-control bg-secondary text-white border-secondary" id="nombre_agente" name="nombre_agente" required placeholder="Ej: Juan Pérez">

                            </div>

                            <button type="submit" class="btn btn-primary">Registrar Agente</button>

                        </form>

                    </div>

                </div>



            </div>

        </div>

    </div>

    <script src="js/bootstrap.bundle.min.js"></script>

    <script src="js/chart.min.js"></script>

    <script src="js/main.js"></script>



</body>

</html>