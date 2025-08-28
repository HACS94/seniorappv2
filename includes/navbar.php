<?php
// includes/navbar.php

// Asegúrate de que la sesión esté iniciada para acceder a $_SESSION['username']
// Es crucial que session_start() sea la primera instrucción PHP en el archivo.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Recuperar el nombre de usuario de la sesión para mostrarlo en el navbar
$nombre_usuario = $_SESSION['username'] ?? 'Invitado'; // Asume que 'username' está en la sesión
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark border-bottom">
    <div class="container-fluid">
        <!-- Botón de toggle para móvil (visible solo en móvil) -->
        <button class="btn btn-link text-white d-md-none me-2" id="sidebar-toggle-mobile">
            <i class="fas fa-bars"></i>
        </button>

        <a class="navbar-brand d-none d-md-block" href="#">
            <!-- Puedes añadir un logo o título aquí si no está en el sidebar -->
        </a>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav ms-auto mt-2 mt-lg-0">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-white" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-user-circle me-1"></i>
                        <?php echo htmlspecialchars($nombre_usuario); ?>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end bg-dark border-secondary" aria-labelledby="navbarDropdown">
                        <a class="dropdown-item text-white" href="perfil.php"><i class="fas fa-user-alt me-2"></i> Perfil</a>
                        <div class="dropdown-divider border-secondary"></div>
                        <a class="dropdown-item text-white" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Cerrar Sesión</a>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script>
    // Script de depuración: Muestra el valor de $_SESSION['username'] en la consola del navegador
    // Esto te ayudará a verificar si la variable de sesión está llegando correctamente.
    console.log("Valor de $_SESSION['username'] en navbar.php:", <?php echo json_encode($nombre_usuario); ?>);
</script>