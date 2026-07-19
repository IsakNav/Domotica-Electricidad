<?php
// ==============================================================================
// admin/productos.php - Gestión de Productos (CRUD AJAX)
// ==============================================================================

require_once __DIR__ . '/auth_check.php';

// B. Procesar peticiones AJAX mutadoras (POST JSON)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $response = ['success' => false, 'message' => ''];
    
    // Leer el payload JSON
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, true);
    
    if (!$input || !isset($input['action'])) {
        $response['message'] = 'Petición inválida o sin acción especificada.';
        echo json_encode($response);
        exit;
    }
    
    $action = $input['action'];
    require_once __DIR__ . '/../config/database.php';
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        if (!$conn) {
            $response['message'] = 'Error al conectar con la base de datos.';
            echo json_encode($response);
            exit;
        }
        
        if ($action === 'crear' || $action === 'editar') {
            $nombre = isset($input['nombre']) ? trim($input['nombre']) : '';
            $tipo = isset($input['tipo']) ? trim($input['tipo']) : '';
            $descripcion = isset($input['descripcion']) ? trim($input['descripcion']) : null;
            $costo = isset($input['costo']) ? floatval($input['costo']) : 0.0;
            $precio_sugerido = isset($input['precio_sugerido']) ? floatval($input['precio_sugerido']) : 0.0;
            $stock = isset($input['stock']) ? intval($input['stock']) : 0;
            
            // Validaciones en servidor
            if (empty($nombre)) {
                throw new Exception("El nombre del producto es obligatorio.");
            }
            if ($tipo !== 'domotica' && $tipo !== 'tradicional') {
                throw new Exception("El tipo de producto no es válido.");
            }
            if ($costo <= 0) {
                throw new Exception("El costo debe ser mayor que 0.");
            }
            if ($precio_sugerido <= 0) {
                throw new Exception("El precio sugerido debe ser mayor que 0.");
            }
            if ($stock < 0) {
                throw new Exception("El stock no puede ser un número negativo.");
            }
            
            if ($action === 'crear') {
                $sql = "INSERT INTO productos (nombre, tipo, descripcion, costo, precio_sugerido, stock) 
                        VALUES (:nombre, :tipo, :descripcion, :costo, :precio_sugerido, :stock)";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':nombre' => $nombre,
                    ':tipo' => $tipo,
                    ':descripcion' => $descripcion,
                    ':costo' => $costo,
                    ':precio_sugerido' => $precio_sugerido,
                    ':stock' => $stock
                ]);
                
                $response['success'] = true;
                $response['id'] = $conn->lastInsertId();
                
            } else {
                $id = intval($input['id']);
                $sql = "UPDATE productos 
                        SET nombre = :nombre, tipo = :tipo, descripcion = :descripcion, 
                            costo = :costo, precio_sugerido = :precio_sugerido, stock = :stock 
                        WHERE id = :id";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':nombre' => $nombre,
                    ':tipo' => $tipo,
                    ':descripcion' => $descripcion,
                    ':costo' => $costo,
                    ':precio_sugerido' => $precio_sugerido,
                    ':stock' => $stock,
                    ':id' => $id
                ]);
                $response['success'] = true;
            }
            
        } elseif ($action === 'eliminar') {
            $id = intval($input['id']);
            
            $sql = "DELETE FROM productos WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            $response['success'] = true;
        } else {
            throw new Exception("Acción no reconocida.");
        }
        
    } catch (PDOException $e) {
        // Detectar si es un error de clave foránea (Constraint violation 1451)
        if ($e->getCode() === '23000' || strpos($e->getMessage(), '1451') !== false) {
            $response['message'] = 'No se puede eliminar el producto porque está asociado a proyectos existentes.';
        } else {
            $response['message'] = 'Error en base de datos: ' . $e->getMessage();
        }
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

// C. Cargar productos para renderizar tabla inicial (GET)
$productos = [];
require_once __DIR__ . '/../config/database.php';
try {
    $db = new Database();
    $conn = $db->getConnection();
    if ($conn) {
        $stmt = $conn->query("SELECT id, nombre, tipo, descripcion, costo, precio_sugerido, stock FROM productos ORDER BY id ASC");
        $productos = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $error_bd = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Productos | Domótica & Electricidad</title>
    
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
            --badge-indigo: rgba(99, 102, 241, 0.15);
            --text-indigo: #4f46e5;
            --badge-slate: rgba(100, 116, 139, 0.1);
            --text-slate: #475569;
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

        .product-type-badge {
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.35rem 0.75rem;
            border-radius: 50rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-domotica {
            background-color: var(--badge-indigo);
            color: var(--text-indigo);
        }

        .badge-tradicional {
            background-color: var(--badge-slate);
            color: var(--text-slate);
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

        /* Inputs de Modal */
        .form-control-custom {
            padding: 0.7rem 1rem;
            border-radius: 0.65rem;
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
            padding: 0.6rem 1.5rem;
            font-weight: 700;
            background-color: var(--primary-color);
            border: none;
            color: #fff;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.2);
        }

        .btn-custom:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.3);
        }

        /* Flash de éxito en fila */
        .row-success-flash {
            background-color: #d1fae5 !important;
            transition: background-color 0.8s ease;
        }

        /* Toasts */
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

    <!-- CONTENEDOR PRINCIPAL -->
    <div class="container-fluid px-4 mb-5">
        
        <!-- Pestañas de Navegación del Administrador -->
        <ul class="nav nav-tabs nav-tabs-custom mb-4">
            <li class="nav-item">
                <a class="nav-link" href="proyectos.php"><i class="bi bi-folder-fill me-1"></i> Gestión de Proyectos</a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" aria-current="page" href="productos.php"><i class="bi bi-box-seam-fill me-1"></i> Gestión de Catálogo de Productos</a>
            </li>
        </ul>

        <!-- Encabezado y Barra de Filtros -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">Catálogo de Productos & Servicios</h3>
                <p class="text-muted mb-0">Cree, modifique o elimine artículos disponibles en la tienda y cotizaciones.</p>
            </div>
            
            <div class="d-flex flex-wrap gap-2 align-items-center w-100 w-md-auto">
                <!-- Filtro Tipo -->
                <div class="d-flex align-items-center gap-2 me-md-3">
                    <label for="tipoFilter" class="text-muted fw-semibold small">Filtrar:</label>
                    <select id="tipoFilter" class="form-select filter-select" style="min-width: 170px;">
                        <option value="all">Todos los Productos</option>
                        <option value="domotica">Domótica & Sensores</option>
                        <option value="tradicional">Tradicional & Eléctrico</option>
                    </select>
                </div>
                
                <!-- Botón Nuevo -->
                <button class="btn btn-primary btn-custom ms-md-auto d-flex align-items-center gap-2 shadow" id="btnNuevoProducto">
                    <i class="bi bi-plus-lg"></i> Nuevo Producto
                </button>
            </div>
        </div>

        <?php if (isset($error_bd)): ?>
            <div class="alert alert-danger" role="alert">
                Error de conexión con la base de datos: <?= htmlspecialchars($error_bd) ?>
            </div>
        <?php endif; ?>

        <!-- TABLA DE PRODUCTOS -->
        <div class="card card-custom overflow-hidden bg-white border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table admin-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 80px;">ID</th>
                            <th>Nombre & Descripción</th>
                            <th style="width: 180px;">Tipo</th>
                            <th style="width: 130px;">Costo</th>
                            <th style="width: 150px;">Precio Sugerido</th>
                            <th style="width: 130px;">Stock</th>
                            <th style="width: 120px;" class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="productsTableBody">
                        <?php if (empty($productos)): ?>
                            <tr id="emptyRow">
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="bi bi-box-seam fs-2 d-block mb-2 text-secondary"></i>
                                    No hay productos cargados en el catálogo.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($productos as $p): 
                                $isDomotica = $p['tipo'] === 'domotica';
                                $tipoClase = $isDomotica ? 'badge-domotica' : 'badge-tradicional';
                                $tipoEtiqueta = $isDomotica ? 'Domótica' : 'Tradicional';
                            ?>
                                <tr class="product-row" 
                                    id="product-row-<?= $p['id'] ?>"
                                    data-id="<?= $p['id'] ?>"
                                    data-tipo="<?= $p['tipo'] ?>"
                                    data-nombre="<?= htmlspecialchars($p['nombre']) ?>"
                                    data-descripcion="<?= htmlspecialchars($p['descripcion'] ?? '') ?>"
                                    data-costo="<?= number_format($p['costo'], 2, '.', '') ?>"
                                    data-precio="<?= number_format($p['precio_sugerido'], 2, '.', '') ?>"
                                    data-stock="<?= $p['stock'] ?>">
                                    
                                    <!-- ID -->
                                    <td class="fw-bold text-secondary">#<?= $p['id'] ?></td>
                                    
                                    <!-- Nombre / Descripción -->
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($p['nombre']) ?></div>
                                        <small class="text-muted d-block text-truncate fs-8" style="max-width: 450px;" title="<?= htmlspecialchars($p['descripcion'] ?? '') ?>">
                                            <?= htmlspecialchars($p['descripcion'] ?? 'Sin descripción.') ?>
                                        </small>
                                    </td>
                                    
                                    <!-- Tipo -->
                                    <td>
                                        <span class="product-type-badge <?= $tipoClase ?>"><?= $tipoEtiqueta ?></span>
                                    </td>
                                    
                                    <!-- Costo -->
                                    <td class="fw-bold text-dark">$<?= number_format($p['costo'], 2, '.', '') ?></td>
                                    
                                    <!-- Precio Sugerido -->
                                    <td class="fw-bold text-primary">$<?= number_format($p['precio_sugerido'], 2, '.', '') ?></td>
                                    
                                    <!-- Stock -->
                                    <td>
                                        <span class="badge <?= $p['stock'] > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2.5 py-1.5 fs-8">
                                            <?= $p['stock'] ?> uds
                                        </span>
                                    </td>
                                    
                                    <!-- Acciones -->
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-2">
                                            <button class="btn btn-sm btn-outline-primary btn-edit" data-id="<?= $p['id'] ?>" title="Editar">
                                                <i class="bi bi-pencil-fill"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger btn-delete" data-id="<?= $p['id'] ?>" title="Eliminar">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- MODAL DE BOOTSTRAP PARA CREAR / EDITAR PRODUCTO -->
    <div class="modal fade" id="productoModal" tabindex="-1" aria-labelledby="productoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 1.25rem; border: none; box-shadow: 0 15px 30px rgba(0,0,0,0.15);">
                <div class="modal-header border-bottom py-3 px-4">
                    <h5 class="modal-title fw-bold" id="productoModalLabel">Nuevo Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <form id="productoForm" novalidate>
                    <div class="modal-body p-4">
                        <input type="hidden" id="formAction" value="crear">
                        <input type="hidden" id="productoIdInput" value="">
                        
                        <div id="modalErrorMsg" class="alert alert-danger d-none py-2 fs-7 mb-3" role="alert"></div>

                        <!-- Nombre -->
                        <div class="mb-3">
                            <label for="prodNombre" class="form-label fw-semibold text-muted fs-7 mb-1">Nombre del Producto *</label>
                            <input type="text" id="prodNombre" class="form-control form-control-custom" required placeholder="Ej. Panel Solar Inteligente" maxlength="100">
                            <div class="invalid-feedback">El nombre es obligatorio.</div>
                        </div>
                        
                        <!-- Tipo -->
                        <div class="mb-3">
                            <label for="prodTipo" class="form-label fw-semibold text-muted fs-7 mb-1">Tipo de Producto *</label>
                            <select id="prodTipo" class="form-select form-control-custom" required>
                                <option value="domotica">Domótica & Sensores</option>
                                <option value="tradicional">Tradicional & Eléctrico</option>
                            </select>
                        </div>
                        
                        <!-- Descripción -->
                        <div class="mb-3">
                            <label for="prodDescripcion" class="form-label fw-semibold text-muted fs-7 mb-1">Descripción</label>
                            <textarea id="prodDescripcion" class="form-control form-control-custom" rows="2" placeholder="Describa brevemente el artículo..."></textarea>
                        </div>
                        
                        <div class="row g-2">
                            <!-- Costo -->
                            <div class="col-6 mb-3">
                                <label for="prodCosto" class="form-label fw-semibold text-muted fs-7 mb-1">Costo ($) *</label>
                                <input type="number" step="0.01" min="0.01" id="prodCosto" class="form-control form-control-custom" required placeholder="0.00">
                                <div class="invalid-feedback">Ingrese un costo válido (> 0).</div>
                            </div>
                            
                            <!-- Precio Sugerido -->
                            <div class="col-6 mb-3">
                                <label for="prodPrecio" class="form-label fw-semibold text-muted fs-7 mb-1">Precio Sugerido ($) *</label>
                                <input type="number" step="0.01" min="0.01" id="prodPrecio" class="form-control form-control-custom" required placeholder="0.00">
                                <div class="invalid-feedback">Ingrese un precio válido (> 0).</div>
                            </div>
                        </div>
                        
                        <!-- Stock -->
                        <div class="mb-1">
                            <label for="prodStock" class="form-label fw-semibold text-muted fs-7 mb-1">Stock de Unidades *</label>
                            <input type="number" step="1" min="0" id="prodStock" class="form-control form-control-custom" required value="0">
                            <div class="invalid-feedback">El stock debe ser entero igual o mayor a 0.</div>
                        </div>
                    </div>
                    
                    <div class="modal-footer border-top p-3 px-4">
                        <button type="button" class="btn btn-outline-secondary px-4 py-2 fw-semibold" style="border-radius: 50rem;" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" id="btnSubmitForm" class="btn btn-primary px-4 py-2 fw-bold" style="border-radius: 50rem;">Guardar Producto</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- CONTENEDOR TOAST PARA NOTIFICACIONES -->
    <div class="toast-container">
        <div id="feedbackToast" class="toast toast-custom align-items-center border-0 p-2" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="2500">
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center gap-2">
                    <i id="toastIcon" class="bi bi-check-circle-fill text-success fs-5"></i>
                    <span id="toastMessage">¡Producto guardado!</span>
                </div>
                <button type="button" class="btn-close btn-close-white m-auto me-2" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- JS de Lógica CRUD AJAX -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Inicializar Modal de Bootstrap
            const productoModalEl = document.getElementById('productoModal');
            const productoModal = new bootstrap.Modal(productoModalEl);
            
            // Inicializar Toast
            const feedbackToast = new bootstrap.Toast(document.getElementById('feedbackToast'));
            const toastIcon = document.getElementById('toastIcon');
            const toastMessage = document.getElementById('toastMessage');
            
            // Formularios, inputs y elementos
            const productoForm = document.getElementById('productoForm');
            const modalTitle = document.getElementById('productoModalLabel');
            const modalErrorMsg = document.getElementById('modalErrorMsg');
            const btnSubmitForm = document.getElementById('btnSubmitForm');
            const formAction = document.getElementById('formAction');
            const productoIdInput = document.getElementById('productoIdInput');
            
            const prodNombre = document.getElementById('prodNombre');
            const prodTipo = document.getElementById('prodTipo');
            const prodDescripcion = document.getElementById('prodDescripcion');
            const prodCosto = document.getElementById('prodCosto');
            const prodPrecio = document.getElementById('prodPrecio');
            const prodStock = document.getElementById('prodStock');
            
            const tableBody = document.getElementById('productsTableBody');
            const tipoFilter = document.getElementById('tipoFilter');

            // ==============================================================================
            // FILTRADO CLIENT-SIDE
            // ==============================================================================
            tipoFilter.addEventListener('change', () => {
                const filterVal = tipoFilter.value;
                const rows = document.querySelectorAll('.product-row');
                
                rows.forEach(row => {
                    if (filterVal === 'all' || row.dataset.tipo === filterVal) {
                        row.classList.remove('d-none');
                    } else {
                        row.classList.add('d-none');
                    }
                });
            });

            // ==============================================================================
            // DETECTAR BOTÓN "NUEVO PRODUCTO"
            // ==============================================================================
            document.getElementById('btnNuevoProducto').addEventListener('click', () => {
                // Resetear formulario
                productoForm.reset();
                productoForm.classList.remove('was-validated');
                modalErrorMsg.classList.add('d-none');
                
                // Configurar Modal para crear
                formAction.value = 'crear';
                productoIdInput.value = '';
                modalTitle.textContent = 'Nuevo Producto';
                btnSubmitForm.textContent = 'Crear Producto';
                
                productoModal.show();
            });

            // ==============================================================================
            // ACCIONES EN LA TABLA (EDITAR / ELIMINAR VÍA EVENT DELEGATION)
            // ==============================================================================
            tableBody.addEventListener('click', (e) => {
                const btnEdit = e.target.closest('.btn-edit');
                const btnDelete = e.target.closest('.btn-delete');
                
                if (btnEdit) {
                    const id = btnEdit.dataset.id;
                    const row = document.getElementById(`product-row-${id}`);
                    
                    // Rellenar modal con data-attributes de la fila
                    productoForm.reset();
                    productoForm.classList.remove('was-validated');
                    modalErrorMsg.classList.add('d-none');
                    
                    formAction.value = 'editar';
                    productoIdInput.value = id;
                    modalTitle.textContent = 'Editar Producto';
                    btnSubmitForm.textContent = 'Guardar Cambios';
                    
                    prodNombre.value = row.dataset.nombre;
                    prodTipo.value = row.dataset.tipo;
                    prodDescripcion.value = row.dataset.descripcion;
                    prodCosto.value = row.dataset.costo;
                    prodPrecio.value = row.dataset.precio;
                    prodStock.value = row.dataset.stock;
                    
                    productoModal.show();
                }
                
                if (btnDelete) {
                    const id = btnDelete.dataset.id;
                    const row = document.getElementById(`product-row-${id}`);
                    const nombre = row.dataset.nombre;
                    
                    if (confirm(`¿Estás seguro de que deseas eliminar el producto "${nombre}"?\nEsta acción no se puede deshacer.`)) {
                        ejecutarEliminacion(id, row);
                    }
                }
            });

            // ==============================================================================
            // VALIDACIÓN DE INPUTS EN TIEMPO REAL (DOBLE CAPA)
            // ==============================================================================
            function validarInputNumerico(input, condicion) {
                input.addEventListener('input', () => {
                    if (condicion(input.value)) {
                        input.classList.remove('is-invalid');
                    } else {
                        input.classList.add('is-invalid');
                    }
                });
            }
            
            // Validar costo > 0
            validarInputNumerico(prodCosto, val => {
                const num = parseFloat(val);
                return !isNaN(num) && num > 0;
            });
            
            // Validar precio sugerido > 0
            validarInputNumerico(prodPrecio, val => {
                const num = parseFloat(val);
                return !isNaN(num) && num > 0;
            });
            
            // Validar stock entero >= 0
            validarInputNumerico(prodStock, val => {
                const num = parseInt(val);
                return !isNaN(num) && num >= 0 && Number.isInteger(parseFloat(val));
            });

            // ==============================================================================
            // ENVÍO DE FORMULARIO (AJAX CREAR / EDITAR)
            // ==============================================================================
            productoForm.addEventListener('submit', (e) => {
                e.preventDefault();
                modalErrorMsg.classList.add('d-none');
                
                // Validar inputs manualmente con los criterios requeridos
                const costoVal = parseFloat(prodCosto.value);
                const precioVal = parseFloat(prodPrecio.value);
                const stockVal = parseFloat(prodStock.value);
                
                let valId = true;
                
                if (isNaN(costoVal) || costoVal <= 0) {
                    prodCosto.classList.add('is-invalid');
                    valId = false;
                }
                if (isNaN(precioVal) || precioVal <= 0) {
                    prodPrecio.classList.add('is-invalid');
                    valId = false;
                }
                if (isNaN(stockVal) || stockVal < 0 || !Number.isInteger(stockVal)) {
                    prodStock.classList.add('is-invalid');
                    valId = false;
                }
                if (!prodNombre.value.trim()) {
                    prodNombre.classList.add('is-invalid');
                    valId = false;
                }
                
                if (!valId) {
                    productoForm.classList.add('was-validated');
                    return;
                }

                // Bloquear botón durante el guardado
                const originalBtnText = btnSubmitForm.textContent;
                btnSubmitForm.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Guardando...';
                btnSubmitForm.disabled = true;

                const payload = {
                    action: formAction.value,
                    id: productoIdInput.value ? parseInt(productoIdInput.value) : null,
                    nombre: prodNombre.value.trim(),
                    tipo: prodTipo.value,
                    descripcion: prodDescripcion.value.trim(),
                    costo: costoVal,
                    precio_sugerido: precioVal,
                    stock: parseInt(prodStock.value)
                };

                // Petición AJAX POST JSON
                fetch('productos.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error de red en el servidor.');
                    }
                    return response.json();
                })
                .then(res => {
                    if (res.success) {
                        // Cerrar modal
                        productoModal.hide();
                        
                        // Lanzar Toast de confirmación
                        toastIcon.className = 'bi bi-check-circle-fill text-success fs-5';
                        toastMessage.textContent = formAction.value === 'crear' 
                            ? '¡Producto creado exitosamente!' 
                            : '¡Producto actualizado correctamente!';
                        feedbackToast.show();
                        
                        // Actualizar DOM reactivo
                        if (formAction.value === 'crear') {
                            payload.id = res.id;
                            
                            // Remover la fila vacía si existe
                            const emptyRow = document.getElementById('emptyRow');
                            if (emptyRow) emptyRow.remove();
                            
                            // Insertar nueva fila al final de la tabla
                            const newRowHtml = makeRowHtml(payload);
                            tableBody.insertAdjacentHTML('beforeend', newRowHtml);
                            
                            // Destello verde en la nueva fila
                            const newRow = document.getElementById(`product-row-${res.id}`);
                            newRow.classList.add('row-success-flash');
                            setTimeout(() => newRow.classList.remove('row-success-flash'), 1200);
                        } else {
                            // Reemplazar fila existente
                            const oldRow = document.getElementById(`product-row-${payload.id}`);
                            const updatedRowHtml = makeRowHtml(payload);
                            
                            // Reemplazar elemento
                            oldRow.outerHTML = updatedRowHtml;
                            
                            // Destello en fila actualizada
                            const updatedRow = document.getElementById(`product-row-${payload.id}`);
                            updatedRow.classList.add('row-success-flash');
                            setTimeout(() => updatedRow.classList.remove('row-success-flash'), 1200);
                        }
                    } else {
                        throw new Error(res.message || 'Error en el servidor al guardar el producto.');
                    }
                })
                .catch(err => {
                    console.error(err);
                    modalErrorMsg.textContent = err.message || 'Error de conexión. Intente más tarde.';
                    modalErrorMsg.classList.remove('d-none');
                })
                .finally(() => {
                    // Restaurar botón
                    btnSubmitForm.textContent = originalBtnText;
                    btnSubmitForm.disabled = false;
                });
            });

            // ==============================================================================
            // FUNCIÓN PARA ELIMINACIÓN AJAX
            // ==============================================================================
            function ejecutarEliminacion(id, row) {
                const payload = {
                    action: 'eliminar',
                    id: parseInt(id)
                };

                fetch('productos.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error al procesar la solicitud.');
                    }
                    return response.json();
                })
                .then(res => {
                    if (res.success) {
                        // Eliminar del DOM con un efecto fade-out simple
                        row.style.transition = 'all 0.4s ease';
                        row.style.opacity = '0';
                        row.style.transform = 'translateX(-20px)';
                        
                        setTimeout(() => {
                            row.remove();
                            // Si se quedó la tabla vacía
                            if (tableBody.querySelectorAll('.product-row').length === 0) {
                                tableBody.innerHTML = `
                                    <tr id="emptyRow">
                                        <td colspan="7" class="text-center text-muted py-5">
                                            <i class="bi bi-box-seam fs-2 d-block mb-2 text-secondary"></i>
                                            No hay productos cargados en el catálogo.
                                        </td>
                                    </tr>
                                `;
                            }
                        }, 400);

                        // Lanzar Toast de éxito
                        toastIcon.className = 'bi bi-trash-fill text-danger fs-5';
                        toastMessage.textContent = 'Producto eliminado con éxito.';
                        feedbackToast.show();
                    } else {
                        throw new Error(res.message || 'No se pudo eliminar el producto.');
                    }
                })
                .catch(err => {
                    console.error(err);
                    // Mostrar alerta de error en la página
                    toastIcon.className = 'bi bi-exclamation-triangle-fill text-danger fs-5';
                    toastMessage.textContent = err.message || 'Error al conectar con el servidor.';
                    feedbackToast.show();
                });
            }

            // ==============================================================================
            // CONSTRUIDOR DINÁMICO DE FILAS HTML (DOM)
            // ==============================================================================
            function makeRowHtml(prod) {
                const isDomotica = prod.tipo === 'domotica';
                const tipoClase = isDomotica ? 'badge-domotica' : 'badge-tradicional';
                const tipoEtiqueta = isDomotica ? 'Domótica' : 'Tradicional';
                const desc = prod.descripcion ? prod.descripcion : 'Sin descripción.';
                const stockInt = parseInt(prod.stock);
                
                return `
                    <tr class="product-row" 
                        id="product-row-${prod.id}"
                        data-id="${prod.id}"
                        data-tipo="${prod.tipo}"
                        data-nombre="${escapeHtml(prod.nombre)}"
                        data-descripcion="${escapeHtml(prod.descripcion || '')}"
                        data-costo="${parseFloat(prod.costo).toFixed(2)}"
                        data-precio="${parseFloat(prod.precio_sugerido).toFixed(2)}"
                        data-stock="${prod.stock}">
                        
                        <td class="fw-bold text-secondary">#${prod.id}</td>
                        <td>
                            <div class="fw-semibold text-dark">${escapeHtml(prod.nombre)}</div>
                            <small class="text-muted d-block text-truncate fs-8" style="max-width: 450px;" title="${escapeHtml(desc)}">
                                ${escapeHtml(desc)}
                            </small>
                        </td>
                        <td>
                            <span class="product-type-badge ${tipoClase}">${tipoEtiqueta}</span>
                        </td>
                        <td class="fw-bold text-dark">$${parseFloat(prod.costo).toFixed(2)}</td>
                        <td class="fw-bold text-primary">$${parseFloat(prod.precio_sugerido).toFixed(2)}</td>
                        <td>
                            <span class="badge ${stockInt > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'} px-2.5 py-1.5 fs-8">
                                ${prod.stock} uds
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-inline-flex gap-2">
                                <button class="btn btn-sm btn-outline-primary btn-edit" data-id="${prod.id}" title="Editar">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger btn-delete" data-id="${prod.id}" title="Eliminar">
                                    <i class="bi bi-trash3-fill"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }

            // Escapa caracteres especiales para evitar ataques XSS
            function escapeHtml(text) {
                if (!text) return '';
                const map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return text.replace(/[&<>"']/g, function(m) { return map[m]; });
            }
        });
    </script>
</body>
</html>
