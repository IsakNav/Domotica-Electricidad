<?php
// ==============================================================================
// cotizar.php - Checkout y Registro de Cotización (Mobile-First)
// ==============================================================================

// 1. PROCESAMIENTO POST (GUARDAR EN BASE DE DATOS BAJO TRANSACCIÓN)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    
    $response = ['success' => false, 'message' => ''];
    
    // Obtener los datos JSON del cuerpo de la petición
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, true);
    
    if (!$input) {
        $response['message'] = 'Datos no recibidos o inválidos.';
        echo json_encode($response);
        exit;
    }
    
    $dni = isset($input['dni']) ? trim($input['dni']) : '';
    $nombre = isset($input['nombre']) ? trim($input['nombre']) : '';
    $telefono = isset($input['telefono']) ? trim($input['telefono']) : '';
    $items = isset($input['items']) ? $input['items'] : [];
    
    // Validaciones básicas
    if (empty($dni) || empty($nombre) || empty($telefono)) {
        $response['message'] = 'Todos los campos del cliente son obligatorios.';
        echo json_encode($response);
        exit;
    }
    
    if (!preg_match('/^\d{8}$/', $dni)) {
        $response['message'] = 'El DNI debe contener exactamente 8 dígitos numéricos.';
        echo json_encode($response);
        exit;
    }
    
    if (empty($items) || !is_array($items)) {
        $response['message'] = 'La cotización debe contener al menos un producto.';
        echo json_encode($response);
        exit;
    }
    
    require_once __DIR__ . '/config/database.php';
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        if (!$conn) {
            $response['message'] = 'Error al conectar con la base de datos.';
            echo json_encode($response);
            exit;
        }
        
        // Iniciar transacción de base de datos
        $conn->beginTransaction();
        
        // A. Verificar si el cliente ya existe por DNI
        $sql_cliente = "SELECT id FROM clientes WHERE dni = :dni";
        $stmt_cliente = $conn->prepare($sql_cliente);
        $stmt_cliente->execute([':dni' => $dni]);
        $cliente = $stmt_cliente->fetch();
        
        if ($cliente) {
            $cliente_id = $cliente['id'];
        } else {
            // Si no existe, crear el cliente
            $sql_insert_cli = "INSERT INTO clientes (dni, nombre, telefono) VALUES (:dni, :nombre, :telefono)";
            $stmt_insert_cli = $conn->prepare($sql_insert_cli);
            $stmt_insert_cli->execute([
                ':dni' => $dni,
                ':nombre' => $nombre,
                ':telefono' => $telefono
            ]);
            $cliente_id = $conn->lastInsertId();
        }
        
        // B. Validar productos en la DB y calcular totales (para evitar manipulación de precios desde el cliente)
        $product_ids = array_column($items, 'id');
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        
        $sql_prod = "SELECT id, costo, precio_sugerido FROM productos WHERE id IN ($placeholders)";
        $stmt_prod = $conn->prepare($sql_prod);
        $stmt_prod->execute($product_ids);
        
        // indexar productos por ID
        $productos_db = [];
        while ($row = $stmt_prod->fetch()) {
            $productos_db[$row['id']] = $row;
        }
        
        $precio_venta = 0;
        $costo_total = 0;
        $items_validos = [];
        
        foreach ($items as $item) {
            $prod_id = intval($item['id']);
            $cantidad = intval($item['cantidad']);
            
            if ($cantidad <= 0) continue;
            
            if (isset($productos_db[$prod_id])) {
                $precio_unitario = floatval($productos_db[$prod_id]['precio_sugerido']);
                $costo_unitario = floatval($productos_db[$prod_id]['costo']);
                
                $precio_venta += $precio_unitario * $cantidad;
                $costo_total += $costo_unitario * $cantidad;
                
                $items_validos[] = [
                    'producto_id' => $prod_id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio_unitario
                ];
            } else {
                throw new Exception("El producto con ID $prod_id no existe en nuestro catálogo.");
            }
        }
        
        if (empty($items_validos)) {
            throw new Exception("Ninguno de los productos en el carrito es válido.");
        }
        
        // C. Crear registro del proyecto (estado por defecto: 'cotizado')
        $sql_proyecto = "INSERT INTO proyectos (cliente_id, estado, precio_venta, costo_total) 
                         VALUES (:cliente_id, 'cotizado', :precio_venta, :costo_total)";
        $stmt_proyecto = $conn->prepare($sql_proyecto);
        $stmt_proyecto->execute([
            ':cliente_id' => $cliente_id,
            ':precio_venta' => $precio_venta,
            ':costo_total' => $costo_total
        ]);
        $proyecto_id = $conn->lastInsertId();
        
        // D. Insertar ítems del proyecto
        $sql_item = "INSERT INTO proyecto_items (proyecto_id, producto_id, cantidad, precio_unitario) 
                     VALUES (:proyecto_id, :producto_id, :cantidad, :precio_unitario)";
        $stmt_item = $conn->prepare($sql_item);
        
        foreach ($items_validos as $it) {
            $stmt_item->execute([
                ':proyecto_id' => $proyecto_id,
                ':producto_id' => $it['producto_id'],
                ':cantidad' => $it['cantidad'],
                ':precio_unitario' => $it['precio_unitario']
            ]);
        }
        
        // Confirmar transacción
        $conn->commit();
        
        $response['success'] = true;
        $response['dni'] = $dni;
        
    } catch (Exception $e) {
        if (isset($conn) && $conn->inTransaction()) {
            $conn->rollBack();
        }
        $response['message'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitud de Cotización | Domótica & Electricidad</title>
    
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

        /* Tarjeta de checkout */
        .card-custom {
            background-color: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 1.25rem;
            box-shadow: var(--card-shadow);
        }

        /* Inputs y Formulario */
        .form-control-custom {
            padding: 0.8rem 1.25rem;
            border-radius: 0.75rem;
            border: 2px solid #e2e8f0;
            font-weight: 500;
            color: #1e293b;
            transition: all 0.3s ease;
        }

        .form-control-custom:focus {
            border-color: var(--primary-color);
            box-shadow: var(--border-glow);
            outline: 0;
        }

        .input-group-text-custom {
            background-color: #f8fafc;
            border: 2px solid #e2e8f0;
            border-right: none;
            color: #64748b;
            border-top-left-radius: 0.75rem;
            border-bottom-left-radius: 0.75rem;
            padding: 0 1rem;
        }

        .input-group-custom .form-control-custom {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        .btn-submit {
            border-radius: 50rem;
            padding: 0.875rem;
            font-weight: 700;
            background-color: var(--primary-color);
            border: none;
            color: #fff;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.3);
        }

        .btn-submit:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.4);
        }

        /* Items de cotización */
        .cotizacion-item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.85rem 0.5rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .cotizacion-item-row:last-child {
            border-bottom: none;
        }

        /* Éxito Animado */
        .success-circle {
            width: 80px;
            height: 80px;
            background-color: #d1fae5;
            color: var(--success-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            margin: 0 auto 1.5rem auto;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.15);
        }

        .dni-display-badge {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            color: #ffffff;
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: 2px;
            padding: 0.75rem 2rem;
            border-radius: 0.75rem;
            display: inline-block;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        /* Animación Fade In */
        .fade-in {
            animation: fadeIn 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
            transform: translateY(10px);
        }

        @keyframes fadeIn {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .nav-link-custom {
            font-weight: 600;
            color: #64748b;
            font-size: 0.95rem;
            transition: color 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-link-custom:hover {
            color: var(--primary-color);
        }
    </style>
</head>
<body>

    <!-- MENÚ SUPERIOR / NAVBAR -->
    <nav class="navbar navbar-expand navbar-custom py-3 mb-4">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="catalogo.php">
                <i class="bi bi-lightning-charge-fill text-warning fs-4"></i>
                <span class="fw-bold text-dark fs-5">Domótica & Electricidad</span>
            </a>
            <div class="ms-auto">
                <a href="catalogo.php" class="nav-link-custom">
                    <i class="bi bi-grid-3x3-gap"></i> Catálogo
                </a>
            </div>
        </div>
    </nav>

    <!-- CONTENEDOR PRINCIPAL -->
    <div class="container py-2 max-width-lg mx-auto" style="max-width: 900px;">
        
        <!-- PANTALLA 1: CARRITO VACÍO (INICIALMENTE OCULTA POR JS SI HAY ITEMS) -->
        <div id="emptyCartView" class="d-none text-center py-5 fade-in">
            <div class="card card-custom p-5 max-width-md mx-auto" style="max-width: 500px;">
                <i class="bi bi-cart-x text-muted mb-3" style="font-size: 4.5rem; opacity: 0.4;"></i>
                <h4 class="fw-bold mb-2">Tu cotización está vacía</h4>
                <p class="text-muted mb-4">No has seleccionado ningún producto del catálogo aún.</p>
                <a href="catalogo.php" class="btn btn-primary btn-submit px-4 d-inline-flex align-items-center justify-content-center gap-2 mx-auto" style="width: auto;">
                    <i class="bi bi-arrow-left"></i> Volver al Catálogo
                </a>
            </div>
        </div>

        <!-- PANTALLA 2: FORMULARIO DE CHECKOUT (SE MUESTRA POR JS SI HAY ITEMS) -->
        <div id="checkoutFormView" class="d-none fade-in">
            
            <div class="text-center mb-4">
                <h2 class="header-title mb-1">Confirmar Cotización</h2>
                <p class="text-muted">Complete sus datos para registrar la solicitud formal de cotización</p>
            </div>
            
            <div class="row g-4">
                <!-- Columna Izquierda: Formulario del Cliente -->
                <div class="col-md-7 col-12">
                    <div class="card card-custom p-4">
                        <h5 class="fw-bold mb-4 text-dark">
                            <i class="bi bi-person-bounding-box text-primary"></i> Datos del Cliente
                        </h5>
                        
                        <!-- Mensaje de error local -->
                        <div id="formError" class="alert alert-danger d-none" role="alert">
                            Todos los campos son obligatorios.
                        </div>
                        
                        <form id="cotizarForm" autocomplete="off">
                            <!-- Input Nombre -->
                            <div class="mb-3">
                                <label for="nombreInput" class="form-label fw-semibold fs-7 text-muted uppercase">Nombre Completo</label>
                                <div class="input-group input-group-custom">
                                    <span class="input-group-text input-group-text-custom"><i class="bi bi-person"></i></span>
                                    <input type="text" id="nombreInput" class="form-control form-control-custom" placeholder="Ej. Juan Pérez Gómez" required maxlength="100">
                                </div>
                            </div>
                            
                            <!-- Input DNI -->
                            <div class="mb-3">
                                <label for="dniInput" class="form-label fw-semibold fs-7 text-muted uppercase">DNI (Documento de Identidad)</label>
                                <div class="input-group input-group-custom">
                                    <span class="input-group-text input-group-text-custom"><i class="bi bi-card-text"></i></span>
                                    <input type="text" id="dniInput" class="form-control form-control-custom" placeholder="Ej. 12345678" required maxlength="8" pattern="\d{8}">
                                    <div class="invalid-feedback">El DNI debe tener exactamente 8 dígitos numéricos.</div>
                                </div>
                            </div>
                            
                            <!-- Input Teléfono -->
                            <div class="mb-4">
                                <label for="telefonoInput" class="form-label fw-semibold fs-7 text-muted uppercase">Teléfono / Celular</label>
                                <div class="input-group input-group-custom">
                                    <span class="input-group-text input-group-text-custom"><i class="bi bi-telephone"></i></span>
                                    <input type="tel" id="telefonoInput" class="form-control form-control-custom" placeholder="Ej. 987654321" required maxlength="20">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-submit w-100 d-flex align-items-center justify-content-center gap-2">
                                <span id="btnSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                <span id="btnText">Registrar Solicitud</span>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Columna Derecha: Resumen del Carrito -->
                <div class="col-md-5 col-12">
                    <div class="card card-custom p-4 bg-white">
                        <h5 class="fw-bold mb-3 text-dark">
                            <i class="bi bi-bag-check text-primary"></i> Resumen
                        </h5>
                        
                        <!-- Lista de items -->
                        <div id="checkoutItemsList" class="mb-3" style="max-height: 250px; overflow-y: auto;">
                            <!-- Dinámico -->
                        </div>
                        
                        <!-- Total -->
                        <div class="border-top pt-3 mt-3 d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold">Total Estimado</span>
                            <span id="checkoutTotal" class="fw-bold fs-4 text-primary">$0.00</span>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>

        <!-- PANTALLA 3: PÁGINA DE ÉXITO (INICIALMENTE OCULTA POR JS) -->
        <div id="successView" class="d-none text-center py-5 fade-in">
            <div class="card card-custom p-5 max-width-md mx-auto" style="max-width: 600px;">
                <div class="success-circle">
                    <i class="bi bi-check-lg"></i>
                </div>
                
                <h3 class="fw-bold text-dark mb-2">¡Cotización Registrada con Éxito!</h3>
                <p class="text-muted mb-4 px-3">
                    Tu solicitud ha sido guardada en nuestro sistema en estado <strong>Cotizado</strong>.
                    Usa el siguiente DNI para realizar el seguimiento en tiempo real de tu proyecto.
                </p>
                
                <div class="mb-4">
                    <div id="successDni" class="dni-display-badge">-</div>
                </div>
                
                <div class="d-flex flex-column gap-2 max-width-xs mx-auto" style="max-width: 320px;">
                    <a id="trackingLink" href="buscar.php" class="btn btn-primary btn-submit w-100 py-3 d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-search"></i> Verificar estado de mi orden
                    </a>
                    
                    <a href="catalogo.php" class="btn btn-outline-secondary w-100 py-2.5 fw-semibold border-2" style="border-radius: 50rem;">
                        Volver al Catálogo
                    </a>
                </div>
            </div>
        </div>

    </div>

    <!-- Bootstrap 5 Bundle JS via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- JS de Cotización y Lógica de Checkout -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Elementos de las vistas principales
            const emptyCartView = document.getElementById('emptyCartView');
            const checkoutFormView = document.getElementById('checkoutFormView');
            const successView = document.getElementById('successView');
            
            // Elementos de resumen y listado
            const checkoutItemsList = document.getElementById('checkoutItemsList');
            const checkoutTotal = document.getElementById('checkoutTotal');
            
            // Formulario e inputs
            const cotizarForm = document.getElementById('cotizarForm');
            const nombreInput = document.getElementById('nombreInput');
            const dniInput = document.getElementById('dniInput');
            const telefonoInput = document.getElementById('telefonoInput');
            const formError = document.getElementById('formError');
            const btnSpinner = document.getElementById('btnSpinner');
            const btnText = document.getElementById('btnText');
            
            // Elementos del éxito
            const successDni = document.getElementById('successDni');
            const trackingLink = document.getElementById('trackingLink');

            // Validación en tiempo real del DNI (solo números y longitud 8)
            dniInput.addEventListener('input', () => {
                dniInput.value = dniInput.value.replace(/\D/g, '');
                if (/^\d{8}$/.test(dniInput.value)) {
                    dniInput.classList.remove('is-invalid');
                } else {
                    dniInput.classList.add('is-invalid');
                }
            });

            // Cargar carrito de sessionStorage
            let cart = [];
            const storedCart = sessionStorage.getItem('cotizacion_cart');
            if (storedCart) {
                try {
                    cart = JSON.parse(storedCart);
                } catch (e) {
                    cart = [];
                }
            }

            // Validar si el carrito tiene productos
            if (cart.length === 0) {
                emptyCartView.classList.remove('d-none');
            } else {
                checkoutFormView.classList.remove('d-none');
                renderSummary();
            }

            // Dibuja el resumen del carrito
            function renderSummary() {
                checkoutItemsList.innerHTML = '';
                let total = 0;
                
                cart.forEach(item => {
                    const itemSubtotal = item.precio * item.cantidad;
                    total += itemSubtotal;
                    
                    const itemHtml = `
                        <div class="cotizacion-item-row">
                            <div style="max-width: 75%;">
                                <div class="fw-semibold text-dark text-truncate small" title="${escapeHtml(item.nombre)}">
                                    ${escapeHtml(item.nombre)}
                                </div>
                                <small class="text-muted d-block fs-8">Cantidad: ${item.cantidad}</small>
                            </div>
                            <span class="fw-bold text-dark fs-7">$${itemSubtotal.toFixed(2)}</span>
                        </div>
                    `;
                    checkoutItemsList.insertAdjacentHTML('beforeend', itemHtml);
                });
                
                checkoutTotal.textContent = `$${total.toFixed(2)}`;
            }

            // Procesar el envío del formulario de cotización
            cotizarForm.addEventListener('submit', (e) => {
                e.preventDefault();
                formError.classList.add('d-none');
                
                const dni = dniInput.value.trim();
                const nombre = nombreInput.value.trim();
                const telefono = telefonoInput.value.trim();

                if (!dni || !nombre || !telefono) {
                    formError.textContent = 'Por favor, complete todos los campos del cliente.';
                    formError.classList.remove('d-none');
                    return;
                }

                const dniRegex = /^\d{8}$/;
                if (!dniRegex.test(dni)) {
                    formError.textContent = 'El DNI debe tener exactamente 8 dígitos numéricos.';
                    formError.classList.remove('d-none');
                    dniInput.classList.add('is-invalid');
                    return;
                } else {
                    dniInput.classList.remove('is-invalid');
                }

                if (cart.length === 0) {
                    formError.textContent = 'El carrito está vacío. No se puede cotizar.';
                    formError.classList.remove('d-none');
                    return;
                }

                // Bloquear botón y mostrar spinner
                btnSpinner.classList.remove('d-none');
                btnText.textContent = 'Registrando...';
                nombreInput.disabled = true;
                dniInput.disabled = true;
                telefonoInput.disabled = true;

                // Estructura del cuerpo POST
                const requestData = {
                    dni: dni,
                    nombre: nombre,
                    telefono: telefono,
                    items: cart.map(item => ({
                        id: item.id,
                        cantidad: item.cantidad
                    }))
                };

                // Enviar la petición AJAX
                fetch('cotizar.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(requestData)
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error en el servidor al guardar la cotización.');
                    }
                    return response.json();
                })
                .then(res => {
                    if (res.success) {
                        // Limpiar sessionStorage del carrito
                        sessionStorage.removeItem('cotizacion_cart');
                        
                        // Configurar pantalla de éxito
                        successDni.textContent = res.dni;
                        trackingLink.href = `buscar.php?dni=${encodeURIComponent(res.dni)}`;
                        
                        // Alternar vistas
                        checkoutFormView.classList.add('d-none');
                        successView.classList.remove('d-none');
                    } else {
                        // Mostrar mensaje de error del servidor
                        formError.textContent = res.message || 'Error al procesar su cotización. Inténtelo de nuevo.';
                        formError.classList.remove('d-none');
                        resetFormButton();
                    }
                })
                .catch(err => {
                    console.error(err);
                    formError.textContent = 'Error de conexión. Inténtelo más tarde.';
                    formError.classList.remove('d-none');
                    resetFormButton();
                });
            });

            function resetFormButton() {
                btnSpinner.classList.add('d-none');
                btnText.textContent = 'Registrar Solicitud';
                nombreInput.disabled = false;
                dniInput.disabled = false;
                telefonoInput.disabled = false;
            }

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
