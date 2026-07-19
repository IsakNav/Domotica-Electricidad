<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Domótica & Electricidad | Soluciones Inteligentes</title>
    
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
            --card-shadow: 0 15px 30px -5px rgba(0, 0, 0, 0.05), 0 10px 15px -5px rgba(0, 0, 0, 0.05);
            --border-glow: 0 0 20px rgba(59, 130, 246, 0.15);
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

        .hero-title {
            font-weight: 800;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -1px;
            font-size: 2.5rem;
        }

        @media (min-width: 768px) {
            .hero-title {
                font-size: 3.5rem;
            }
        }

        .card-custom {
            background-color: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 1.25rem;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .card-custom:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 35px -5px rgba(0, 0, 0, 0.08);
        }

        .form-control-custom {
            padding: 0.9rem 1.25rem;
            border-radius: 0.75rem;
            border: 2px solid #e2e8f0;
            font-weight: 500;
            transition: all 0.3s ease;
            font-size: 1.05rem;
        }

        .form-control-custom:focus {
            border-color: var(--primary-color);
            box-shadow: var(--border-glow);
            outline: 0;
        }

        .btn-custom-primary {
            border-radius: 50rem;
            padding: 0.9rem 2rem;
            font-weight: 700;
            background-color: var(--primary-color);
            border: none;
            color: #fff;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.3);
            font-size: 1.05rem;
        }

        .btn-custom-primary:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.4);
            color: #fff;
        }

        .btn-custom-secondary {
            border-radius: 50rem;
            padding: 0.9rem 2rem;
            font-weight: 700;
            background-color: #ffffff;
            border: 2px solid #e2e8f0;
            color: #475569;
            transition: all 0.3s ease;
            font-size: 1.05rem;
        }

        .btn-custom-secondary:hover {
            background-color: #f8fafc;
            border-color: #cbd5e1;
            color: #1e293b;
            transform: translateY(-1px);
        }

        /* Icono decorativo */
        .icon-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .bg-blue-light {
            background-color: rgba(59, 130, 246, 0.1);
            color: var(--primary-color);
        }

        .bg-orange-light {
            background-color: rgba(249, 115, 22, 0.1);
            color: #f97316;
        }

        footer {
            margin-top: auto;
            border-top: 1px solid rgba(226, 232, 240, 0.8);
            background-color: #ffffff;
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand navbar-custom py-3">
        <div class="container px-4">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <i class="bi bi-lightning-charge-fill text-warning fs-4"></i>
                <span class="fw-bold text-dark fs-5">Domótica & Electricidad</span>
            </a>
            <div class="ms-auto d-flex align-items-center gap-2">
                <a href="admin/proyectos.php" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 fw-semibold px-3 py-1.5" style="border-radius: 50rem;">
                    <i class="bi bi-person-fill-lock"></i> Panel Admin
                </a>
            </div>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <div class="container px-4 py-5 my-auto">
        <!-- HERO SECTION -->
        <div class="text-center mb-5">
            <h1 class="hero-title mb-3">Automatiza y Protege tu Hogar</h1>
            <p class="text-muted mx-auto fs-5" style="max-width: 650px;">
                Ofrecemos servicios de domótica avanzada e instalaciones eléctricas de primera calidad. 
                Cotiza soluciones a tu medida y consulta el estado de tus proyectos en tiempo real.
            </p>
        </div>

        <div class="row g-4 justify-content-center">
            <!-- SECCIÓN 1: SEGUIMIENTO DE PROYECTO (DNI) -->
            <div class="col-md-6 col-lg-5">
                <div class="card card-custom p-4 p-lg-5 h-100">
                    <div class="icon-circle bg-blue-light">
                        <i class="bi bi-search fs-3"></i>
                    </div>
                    <h3 class="fw-bold text-dark mb-2">Consulta de Estado</h3>
                    <p class="text-muted small mb-4">
                        ¿Ya solicitaste una instalación? Ingresa tu DNI para ver el timeline de avance y conocer al técnico asignado.
                    </p>
                    
                    <form action="buscar.php" method="GET" class="mt-auto">
                        <div class="mb-3">
                            <label for="dni" class="form-label fw-semibold text-muted small">DNI del Cliente</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0 border-2" style="border-radius: 0.75rem 0 0 0.75rem; border-color: #e2e8f0;">
                                    <i class="bi bi-card-text"></i>
                                </span>
                                <input type="text" id="dni" name="dni" class="form-control form-control-custom border-start-0 ps-1" required placeholder="Ej. 12345678" maxlength="8" pattern="\d{8}" style="border-radius: 0 0.75rem 0.75rem 0;">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-custom-primary w-100 d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-arrow-right-circle-fill"></i> Consultar Estado
                        </button>
                    </form>
                </div>
            </div>

            <!-- SECCIÓN 2: CATÁLOGO DE PRODUCTOS -->
            <div class="col-md-6 col-lg-5">
                <div class="card card-custom p-4 p-lg-5 h-100 d-flex flex-column">
                    <div class="icon-circle bg-orange-light">
                        <i class="bi bi-grid-3x3-gap fs-3"></i>
                    </div>
                    <h3 class="fw-bold text-dark mb-2">Catálogo & Cotizaciones</h3>
                    <p class="text-muted small mb-4">
                        Explora nuestra gama de productos para automatización (domótica) y materiales de electricidad tradicional. 
                        Arma tu cotización al instante.
                    </p>
                    
                    <div class="mt-auto">
                        <div class="d-flex flex-column gap-2">
                            <div class="d-flex align-items-center gap-2 small text-muted mb-2">
                                <i class="bi bi-check2 text-success"></i> Domótica y sensores inteligentes
                            </div>
                            <div class="d-flex align-items-center gap-2 small text-muted mb-2">
                                <i class="bi bi-check2 text-success"></i> Materiales eléctricos certificados
                            </div>
                            <div class="d-flex align-items-center gap-2 small text-muted mb-4">
                                <i class="bi bi-check2 text-success"></i> Cotizador integrado sin registros molestos
                            </div>
                        </div>
                        <a href="catalogo.php" class="btn btn-custom-secondary w-100 d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-cart3"></i> Explorar Catálogo
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="py-4 text-center">
        <div class="container px-4">
            <p class="text-muted small mb-0">
                &copy; 2026 Domótica & Electricidad. Todos los derechos reservados.
            </p>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dniInput = document.getElementById('dni');
            if (dniInput) {
                dniInput.addEventListener('input', () => {
                    dniInput.value = dniInput.value.replace(/\D/g, '');
                });
            }
        });
    </script>
</body>
</html>
