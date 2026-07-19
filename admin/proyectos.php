<?php
// ==============================================================================
// admin/proyectos.php - Panel de Administración de Proyectos
// ==============================================================================

require_once __DIR__ . '/auth_check.php';
$is_logged_in = true;

// C. Procesar Petición AJAX de Actualización de Proyecto
if ($is_logged_in && $_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['login_submit'])) {
    header('Content-Type: application/json; charset=utf-8');
    $response = ['success' => false, 'message' => ''];
    
    // Leer el payload JSON
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, true);
    
    if (!$input || !isset($input['id'])) {
        $response['message'] = 'Datos insuficientes para procesar la actualización.';
        echo json_encode($response);
        exit;
    }
    
    $id = intval($input['id']);
    $estado = isset($input['estado']) ? trim($input['estado']) : '';
    $tecnico_id = isset($input['tecnico_id']) && $input['tecnico_id'] !== '' ? intval($input['tecnico_id']) : null;
    $precio_venta = isset($input['precio_venta']) && $input['precio_venta'] !== '' ? floatval($input['precio_venta']) : null;
    $costo_total = isset($input['costo_total']) && $input['costo_total'] !== '' ? floatval($input['costo_total']) : null;
    $notas = isset($input['notas']) ? trim($input['notas']) : null;
    
    // Validar estado ENUM
    $estados_validos = ['cotizado', 'preparacion', 'instalacion', 'finalizado'];
    if (!in_array($estado, $estados_validos)) {
        $response['message'] = 'Estado de proyecto no válido.';
        echo json_encode($response);
        exit;
    }
    
    require_once __DIR__ . '/../config/database.php';
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        if (!$conn) {
            $response['message'] = 'Error de conexión con la base de datos.';
            echo json_encode($response);
            exit;
        }
        
        $sql_update = "UPDATE proyectos 
                       SET estado = :estado, 
                           tecnico_id = :tecnico_id, 
                           precio_venta = :precio_venta, 
                           costo_total = :costo_total, 
                           notas = :notas 
                       WHERE id = :id";
                       
        $stmt = $conn->prepare($sql_update);
        $stmt->execute([
            ':estado' => $estado,
            ':tecnico_id' => $tecnico_id,
            ':precio_venta' => $precio_venta,
            ':costo_total' => $costo_total,
            ':notas' => $notas,
            ':id' => $id
        ]);
        
        $response['success'] = true;
        
    } catch (Exception $e) {
        $response['message'] = 'Error al actualizar base de datos: ' . $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

// D. Si está logueado, cargar proyectos y técnicos para la vista
$proyectos = [];
$tecnicos = [];

if ($is_logged_in) {
    require_once __DIR__ . '/../config/database.php';
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        if ($conn) {
            // 1. Obtener todos los técnicos activos para los selectores
            $stmt_tec = $conn->query("SELECT id, nombre FROM tecnicos WHERE activo = 1 ORDER BY nombre ASC");
            $tecnicos = $stmt_tec->fetchAll();
            
            // 2. Obtener todos los proyectos
            $sql_proy = "SELECT 
                            p.id,
                            p.estado,
                            p.tecnico_id,
                            p.precio_venta,
                            p.costo_total,
                            p.notas,
                            c.dni AS cliente_dni,
                            c.nombre AS cliente_nombre,
                            t.nombre AS tecnico_nombre
                        FROM proyectos p
                        INNER JOIN clientes c ON p.cliente_id = c.id
                        LEFT JOIN tecnicos t ON p.tecnico_id = t.id
                        ORDER BY p.created_at DESC";
            $stmt_proy = $conn->query($sql_proy);
            $proyectos = $stmt_proy->fetchAll();
        }
    } catch (Exception $e) {
        $error_bd = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración | Domótica & Electricidad</title>
    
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
            --success-color: #10b981;      /* Verde esmeralda */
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
            flex-direction: column;
        }

        .navbar-custom {
            background-color: #ffffff;
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }

        .header-title {
            font-weight: 800;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .card-custom {
            background-color: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 1.25rem;
            box-shadow: var(--card-shadow);
        }

        /* Estilo Login */
        .login-container {
            max-width: 400px;
            margin: auto;
            width: 100%;
            padding: 1.5rem;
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

        /* Tabla de administración */
        .admin-table th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e2e8f0;
            padding: 1rem;
        }

        .admin-table td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        /* Inputs dentro de la tabla */
        .table-input {
            padding: 0.4rem 0.75rem;
            border-radius: 0.5rem;
            border: 1px solid #cbd5e1;
            font-size: 0.9rem;
            font-weight: 500;
            transition: border-color 0.2s;
        }

        .table-input:focus {
            border-color: var(--primary-color);
            outline: none;
        }

        .row-success-flash {
            background-color: #d1fae5 !important;
            transition: background-color 0.8s ease;
        }

        /* Filtros */
        .filter-select {
            padding: 0.5rem 1.5rem 0.5rem 1rem;
            border-radius: 50rem;
            border: 2px solid #e2e8f0;
            font-weight: 600;
            color: #475569;
            font-size: 0.9rem;
            outline: none;
        }

        .filter-select:focus {
            border-color: var(--primary-color);
        }

        /* Toasts de Feedback */
        .toast-container {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            z-index: 1060;
        }

        .toast-custom {
            background-color: #0f172a;
            color: #ffffff;
            border-radius: 0.75rem;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
            font-weight: 500;
        }

        /* Navegación admin */
        .nav-tabs-custom {
            border-bottom: 2px solid #e2e8f0;
        }
        .nav-tabs-custom .nav-link {
            border: none;
            color: #64748b;
            font-weight: 600;
            padding: 0.75rem 1.25rem;
            border-radius: 0;
            border-bottom: 2px solid transparent;
            transition: all 0.2s ease;
        }
        .nav-tabs-custom .nav-link.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
            background: transparent;
        }
        .nav-tabs-custom .nav-link:hover:not(.active) {
            color: #334155;
            border-bottom-color: #cbd5e1;
        }
    </style>
</head>
<body>

    <!-- A. VISTA DE LOGIN SI NO ESTÁ AUTENTICADO -->
    <?php if (!$is_logged_in): ?>
        <div class="login-container">
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center bg-white rounded-circle shadow-sm p-3 mb-2 border border-light">
                    <i class="bi bi-shield-lock-fill text-primary fs-3"></i>
                </div>
                <h3 class="header-title mb-1">Admin Panel</h3>
                <p class="text-muted small">Ingrese sus credenciales de administración</p>
            </div>
            
            <div class="card card-custom p-4 bg-white">
                <?php if (!empty($login_error)): ?>
                    <div class="alert alert-danger py-2 small" role="alert">
                        <?= $login_error ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="proyectos.php">
                    <input type="hidden" name="login_submit" value="1">
                    
                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold fs-7 text-muted">Usuario</label>
                        <input type="text" id="username" name="username" class="form-control form-control-custom" required placeholder="Ej. admin">
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold fs-7 text-muted">Contraseña</label>
                        <input type="password" id="password" name="password" class="form-control form-control-custom" required placeholder="••••••••">
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-custom w-100">Iniciar Sesión</button>
                </form>
            </div>
        </div>
        
    <!-- B. VISTA DEL PANEL DE ADMINISTRACIÓN SI ESTÁ AUTENTICADO -->
    <?php else: ?>
        
        <!-- NAVBAR -->
        <nav class="navbar navbar-expand navbar-custom py-3 mb-4">
            <div class="container-fluid px-4">
                <a class="navbar-brand d-flex align-items-center gap-2" href="#">
                    <i class="bi bi-lightning-charge-fill text-warning fs-4"></i>
                    <span class="fw-bold text-dark fs-5">Domótica & Electricidad <span class="badge bg-primary fs-8 ms-1">Admin</span></span>
                </a>
                <div class="ms-auto d-flex align-items-center gap-3">
                    <a href="../catalogo.php" class="btn btn-sm btn-outline-secondary d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-grid-3x3-gap"></i> Catálogo público
                    </a>
                    <a href="login.php?action=logout" class="btn btn-sm btn-danger d-flex align-items-center gap-1 fw-bold px-3 py-1.5" style="border-radius: 50rem;">
                        <i class="bi bi-box-arrow-right"></i> Salir
                    </a>
                </div>
            </div>
        </nav>

        <!-- CONTENIDO -->
        <div class="container-fluid px-4 mb-5">
            
            <!-- Pestañas de Navegación del Administrador -->
            <ul class="nav nav-tabs nav-tabs-custom mb-4">
                <li class="nav-item">
                    <a class="nav-link active" aria-current="page" href="proyectos.php"><i class="bi bi-folder-fill me-1"></i> Gestión de Proyectos</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="productos.php"><i class="bi bi-box-seam-fill me-1"></i> Gestión de Catálogo de Productos</a>
                </li>
            </ul>

            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Gestión de Proyectos</h3>
                    <p class="text-muted mb-0">Consulte y actualice los estados, técnicos e importes de los proyectos de clientes.</p>
                </div>
                
                <!-- Filtro por Estado -->
                <div class="d-flex align-items-center gap-2">
                    <label for="estadoFilter" class="text-muted fw-semibold small">Filtrar:</label>
                    <select id="estadoFilter" class="form-select filter-select">
                        <option value="all">Todos los Estados</option>
                        <option value="cotizado">Cotizado</option>
                        <option value="preparacion">Materiales en Preparación</option>
                        <option value="instalacion">Instalación</option>
                        <option value="finalizado">Finalizado</option>
                    </select>
                </div>
            </div>

            <?php if (isset($error_bd)): ?>
                <div class="alert alert-danger" role="alert">
                    Error al cargar base de datos: <?= htmlspecialchars($error_bd) ?>
                </div>
            <?php endif; ?>

            <!-- TABLA DE PROYECTOS -->
            <div class="card card-custom overflow-hidden bg-white border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table admin-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th style="width: 80px;">ID</th>
                                <th style="width: 220px;">Cliente (DNI)</th>
                                <th style="width: 170px;">Estado</th>
                                <th style="width: 200px;">Técnico Asignado</th>
                                <th style="width: 120px;">Precio Venta ($)</th>
                                <th style="width: 120px;">Costo Total ($)</th>
                                <th>Notas / Observaciones</th>
                                <th style="width: 110px;" class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="projectsTableBody">
                            <?php if (empty($proyectos)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-5">
                                        <i class="bi bi-folder2-open fs-2 d-block mb-2 text-secondary"></i>
                                        No hay proyectos registrados en el sistema.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($proyectos as $p): ?>
                                    <tr data-id="<?= $p['id'] ?>" data-estado="<?= $p['estado'] ?>" class="project-row">
                                        <!-- ID -->
                                        <td class="fw-bold text-secondary">#<?= $p['id'] ?></td>
                                        
                                        <!-- Cliente -->
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($p['cliente_nombre']) ?></div>
                                            <small class="text-muted d-block fs-8"><i class="bi bi-card-text"></i> DNI: <?= htmlspecialchars($p['cliente_dni']) ?></small>
                                        </td>
                                        
                                        <!-- Estado -->
                                        <td>
                                            <select class="form-select table-input select-estado" data-id="<?= $p['id'] ?>">
                                                <option value="cotizado" <?= $p['estado'] === 'cotizado' ? 'selected' : '' ?>>Cotizado</option>
                                                <option value="preparacion" <?= $p['estado'] === 'preparacion' ? 'selected' : '' ?>>Materiales en Preparación</option>
                                                <option value="instalacion" <?= $p['estado'] === 'instalacion' ? 'selected' : '' ?>>Instalación</option>
                                                <option value="finalizado" <?= $p['estado'] === 'finalizado' ? 'selected' : '' ?>>Finalizado</option>
                                            </select>
                                        </td>
                                        
                                        <!-- Técnico -->
                                        <td>
                                            <select class="form-select table-input select-tecnico" data-id="<?= $p['id'] ?>">
                                                <option value="">-- Sin Asignar --</option>
                                                <?php foreach ($tecnicos as $t): ?>
                                                    <option value="<?= $t['id'] ?>" <?= $p['tecnico_id'] == $t['id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($t['nombre']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        
                                        <!-- Precio Venta -->
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-light text-muted border-end-0">$</span>
                                                <input type="number" step="0.01" class="form-control table-input input-precio border-start-0 ps-1" style="min-width: 80px;" value="<?= $p['precio_venta'] !== null ? number_format($p['precio_venta'], 2, '.', '') : '' ?>" data-id="<?= $p['id'] ?>">
                                            </div>
                                        </td>
                                        
                                        <!-- Costo Total -->
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-light text-muted border-end-0">$</span>
                                                <input type="number" step="0.01" class="form-control table-input input-costo border-start-0 ps-1" style="min-width: 80px;" value="<?= $p['costo_total'] !== null ? number_format($p['costo_total'], 2, '.', '') : '' ?>" data-id="<?= $p['id'] ?>">
                                            </div>
                                        </td>
                                        
                                        <!-- Notas -->
                                        <td>
                                            <textarea class="form-control table-input input-notas" rows="1" style="resize: vertical; min-height: 38px;" data-id="<?= $p['id'] ?>"><?= htmlspecialchars($p['notas'] ?? '') ?></textarea>
                                        </td>
                                        
                                        <!-- Acciones -->
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-primary btn-save-project px-3 d-flex align-items-center gap-1 mx-auto" data-id="<?= $p['id'] ?>">
                                                <i class="bi bi-save-fill"></i> Guardar
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- CONTENEDOR TOAST PARA NOTIFICACIONES -->
        <div class="toast-container">
            <div id="feedbackToast" class="toast toast-custom align-items-center border-0 p-2" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="2500">
                <div class="d-flex">
                    <div class="toast-body d-flex align-items-center gap-2">
                        <i id="toastIcon" class="bi bi-check-circle-fill text-success fs-5"></i>
                        <span id="toastMessage">¡Proyecto actualizado con éxito!</span>
                    </div>
                    <button type="button" class="btn-close btn-close-white m-auto me-2" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        </div>

        <!-- LÓGICA DE ACTUALIZACIÓN AJAX Y FILTRADO -->
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const estadoFilter = document.getElementById('estadoFilter');
                const projectRows = document.querySelectorAll('.project-row');
                const feedbackToast = new bootstrap.Toast(document.getElementById('feedbackToast'));
                const toastIcon = document.getElementById('toastIcon');
                const toastMessage = document.getElementById('toastMessage');

                // A. FILTRADO CLIENT-SIDE
                estadoFilter.addEventListener('change', () => {
                    const filterValue = estadoFilter.value;
                    
                    projectRows.forEach(row => {
                        const rowEstado = row.dataset.estado;
                        if (filterValue === 'all' || rowEstado === filterValue) {
                            row.classList.remove('d-none');
                        } else {
                            row.classList.add('d-none');
                        }
                    });
                });

                // B. ACTUALIZACIÓN ASÍNCRONA (AJAX)
                document.querySelectorAll('.btn-save-project').forEach(button => {
                    button.addEventListener('click', () => {
                        const id = button.dataset.id;
                        const row = document.querySelector(`.project-row[data-id="${id}"]`);
                        
                        // Obtener valores de la fila
                        const estado = row.querySelector('.select-estado').value;
                        const tecnico_id = row.querySelector('.select-tecnico').value;
                        const precio_venta = row.querySelector('.input-precio').value;
                        const costo_total = row.querySelector('.input-costo').value;
                        const notas = row.querySelector('.input-notas').value;

                        // Desactivar temporalmente botón
                        const origHtml = button.innerHTML;
                        button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
                        button.disabled = true;

                        const requestData = {
                            id: id,
                            estado: estado,
                            tecnico_id: tecnico_id === '' ? null : tecnico_id,
                            precio_venta: precio_venta === '' ? null : precio_venta,
                            costo_total: costo_total === '' ? null : costo_total,
                            notas: notas
                        };

                        // Petición AJAX POST
                        fetch('proyectos.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify(requestData)
                        })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Error en el servidor al actualizar el proyecto.');
                            }
                            return response.json();
                        })
                        .then(res => {
                            if (res.success) {
                                // Actualizar el data-attribute de la fila para que el filtro funcione
                                row.dataset.estado = estado;
                                
                                // Feedback visual en el botón
                                button.innerHTML = '<i class="bi bi-check-lg"></i> ¡Guardado!';
                                button.classList.replace('btn-primary', 'btn-success');

                                // Parpadeo verde en la fila
                                row.classList.add('row-success-flash');

                                // Lanzar Toast de éxito
                                toastIcon.className = 'bi bi-check-circle-fill text-success fs-5';
                                toastMessage.textContent = '¡Proyecto actualizado correctamente!';
                                feedbackToast.show();

                                setTimeout(() => {
                                    row.classList.remove('row-success-flash');
                                    button.innerHTML = origHtml;
                                    button.classList.replace('btn-success', 'btn-primary');
                                    button.disabled = false;
                                }, 1200);
                            } else {
                                throw new Error(res.message || 'No se pudo guardar la información.');
                            }
                        })
                        .catch(err => {
                            console.error(err);
                            
                            // Feedback de error
                            button.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Error';
                            button.classList.replace('btn-primary', 'btn-danger');

                            // Lanzar Toast de error
                            toastIcon.className = 'bi bi-exclamation-triangle-fill text-danger fs-5';
                            toastMessage.textContent = err.message || 'Error de conexión. Intente nuevamente.';
                            feedbackToast.show();

                            setTimeout(() => {
                                button.innerHTML = origHtml;
                                button.classList.replace('btn-danger', 'btn-primary');
                                button.disabled = false;
                            }, 2500);
                        });
                    });
                });
            });
        </script>

    <?php endif; ?>

    <!-- Bootstrap 5 Bundle JS via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
