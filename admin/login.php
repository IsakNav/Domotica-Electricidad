<?php
// ==============================================================================
// admin/login.php - Pantalla de Inicio y Cierre de Sesión Administrativa
// ==============================================================================

session_start();
require_once __DIR__ . '/../config/auth.php';

// A. Procesar Cierre de Sesión
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    // Destruir sesión completamente
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header("Location: login.php");
    exit;
}

// B. Redirigir si ya está logueado
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: proyectos.php");
    exit;
}

// C. Procesar Formulario de Login
$login_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = isset($_POST['username']) ? trim($_POST['username']) : '';
    $pass = isset($_POST['password']) ? trim($_POST['password']) : '';
    
    if ($user === ADMIN_USER && password_verify($pass, ADMIN_HASH)) {
        $_SESSION['admin_logged_in'] = true;
        header("Location: proyectos.php");
        exit;
    } else {
        $login_error = 'Usuario o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | Panel Administrativo</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Font - Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #3b82f6;      /* Azul moderno */
            --primary-hover: #2563eb;
            --bg-gradient-start: #f8fafc;  /* Slate 50 */
            --bg-gradient-end: #f1f5f9;    /* Slate 100 */
            --card-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
            --border-glow: 0 0 15px rgba(59, 130, 246, 0.15);
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
            min-height: 100vh;
            color: #1e293b;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            max-width: 400px;
            width: 100%;
            padding: 1.5rem;
        }

        .card-custom {
            background-color: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 1.25rem;
            box-shadow: var(--card-shadow);
        }

        .form-control-custom {
            padding: 0.8rem 1.25rem;
            border-radius: 0.75rem;
            border: 2px solid #e2e8f0;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .form-control-custom:focus {
            border-color: var(--primary-color);
            box-shadow: var(--border-glow);
            outline: 0;
        }

        .btn-custom {
            border-radius: 50rem;
            padding: 0.8rem;
            font-weight: 700;
            background-color: var(--primary-color);
            border: none;
            color: #fff;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.3);
        }

        .btn-custom:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.4);
        }

        .header-title {
            font-weight: 800;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }
    </style>
</head>
<body>

    <div class="login-container">
        <!-- CABECERA -->
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-white rounded-circle shadow-sm p-3 mb-2 border border-light">
                <i class="bi bi-shield-lock-fill text-primary fs-3"></i>
            </div>
            <h3 class="header-title mb-1">Admin Panel</h3>
            <p class="text-muted small">Ingrese sus credenciales de administración</p>
        </div>
        
        <!-- CARD LOGIN -->
        <div class="card card-custom p-4 bg-white">
            <?php if (!empty($login_error)): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    <?= $login_error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold fs-7 text-muted">Usuario</label>
                    <input type="text" id="username" name="username" class="form-control form-control-custom" required placeholder="Ej. admin" autofocus autocomplete="username">
                </div>
                
                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold fs-7 text-muted">Contraseña</label>
                    <input type="password" id="password" name="password" class="form-control form-control-custom" required placeholder="••••••••" autocomplete="current-password">
                </div>
                
                <button type="submit" class="btn btn-primary btn-custom w-100">Iniciar Sesión</button>
            </form>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
