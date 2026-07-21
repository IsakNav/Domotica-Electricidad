# Guía de Despliegue — Domótica & Electricidad

> **Duración objetivo:** ~1 mes (suficiente para presentar el curso).
> **Costo:** $0 USD — no requiere tarjeta de crédito.
> **Stack de producción:** PHP 8 + MySQL/MariaDB + Apache (LiteSpeed).
> **Hosting elegido:** [InfinityFree](https://www.infinityfree.com/).

Esta guía te lleva **de cero a producción** en aproximadamente 30–45 minutos, incluso si es la primera vez que despliegas un proyecto PHP.

---

## 📑 Tabla de contenidos

0. [Prerrequisitos](#0-prerrequisitos)
1. [Crear la cuenta en InfinityFree](#1-crear-la-cuenta-en-infinityfree)
2. [Crear la cuenta de hosting gratuita](#2-crear-la-cuenta-de-hosting-gratuita)
3. [Crear la base de datos MySQL](#3-crear-la-base-de-datos-mysql)
4. [Subir el proyecto al hosting](#4-subir-el-proyecto-al-hosting)
5. [Importar el esquema de la base de datos](#5-importar-el-esquema-de-la-base-de-datos)
6. [Configurar el archivo `.env`](#6-configurar-el-archivo-env)
7. [Probar el sitio](#7-probar-el-sitio)
8. [Estructura final del proyecto desplegado](#8-estructura-final-del-proyecto-desplegado)
9. [Problemas frecuentes](#9-problemas-frecuentes)
10. [Límites del hosting gratuito](#10-límites-del-hosting-gratuito)
11. [Mantenimiento y baja del servicio](#11-mantenimiento-y-baja-del-servicio)

---

## 0. Prerrequisitos

- Una cuenta de correo electrónico válida (Gmail, Outlook, etc.).
- Un navegador moderno (Chrome, Firefox, Edge).
- El proyecto empaquetado como ZIP: **`dist/domotica-electricidad.zip`**.
  - Si lo recibiste listo, úsalo tal cual.
  - Si lo estás generando tú mismo desde el código fuente, ejecuta `bash deploy/build.sh` y se creará automáticamente.
- *(Opcional)* [FileZilla](https://filezilla-project.org/) — solo si el método ZIP falla.

---

## 1. Crear la cuenta en InfinityFree

1. Ve a **https://www.infinityfree.com/** y haz clic en **«Sign Up»** (arriba a la derecha).
2. Completa el formulario:
   - **Email:** tu correo.
   - **Password:** una contraseña fuerte.
3. Confirma desde el correo de verificación que llega a tu bandeja.
4. Inicia sesión en **https://app.infinityfree.com/**.

---

## 2. Crear la cuenta de hosting gratuita

1. Dentro del panel, ve a **«Accounts»** (menú izquierdo).
2. Haz clic en **«Create Account»**.
3. Configura:
   - **Subdomain:** elige un nombre descriptivo, por ejemplo:
     `tu-proyecto.infinityfreeapp.com`
     *(Esta será tu URL pública.)*
   - **Account Label:** cualquier nombre para identificarlo (ej. `domotica`).
4. Haz clic en **«Create»**.
5. Espera 1–3 minutos a que se aprovisione (te llega un correo).

> 📝 **Apunta estos datos** (los verás en el panel):
> - **FTP Hostname** (ej. `ftpupload.net`)
> - **FTP Username**
> - **FTP Password**
> - **Directorio remoto** (siempre `htdocs`)

---

## 3. Crear la base de datos MySQL

1. En el panel, ve a **«MySQL Databases»**.
2. Haz clic en **«Create New Database»**.
3. El sistema te asignará un prefijo (ej. `if0_42463486_`). Anota **todo**:
   - **MySQL Hostname** (ej. `sql206.infinityfree.com`)
   - **MySQL Username** (ej. `if0_42463486`)
   - **MySQL Database Name** (ej. `if0_42463486_db_domotica`)
   - **MySQL Password** (la que tú elijas — *guárdala, no se puede recuperar*)

> ⚠️ **Guarda esa contraseña AHORA.** InfinityFree no la vuelve a mostrar.

---

## 4. Subir el proyecto al hosting

### 4.1. Método recomendado — Upload & Unzip

El File Manager de InfinityFree tiene la función **«Upload & Unzip»** en la barra lateral. Sube un ZIP y se extrae solo en `htdocs/`.

#### 4.1.1. Limpiar `htdocs/`

1. En el panel, abre **«File Manager»**.
2. Entra a la carpeta **`htdocs`**.
3. **Borra** cualquier archivo por defecto (`default.php`, `index.html`, `404.html`).
   - Selecciónalo → botón **«Delete»** arriba a la derecha.

#### 4.1.2. Subir y extraer

1. En la barra lateral izquierda, busca **«Upload & Unzip»**.
2. Clic → selecciona **`dist/domotica-electricidad.zip`** desde tu PC.
3. Cuando termine la subida, el sistema preguntará **«Where do you want to extract?»**:
   - Deja la ruta **`/htdocs/`** por defecto.
   - Clic en **«Extract»**.
4. Espera unos segundos. `htdocs/` queda poblado con todo el proyecto.

### 4.2. Plan B — Subida por FTP con FileZilla

Si «Upload & Unzip» falla o no aparece:

1. Descarga e instala **[FileZilla](https://filezilla-project.org/)**.
2. Conéctate con los datos del paso 2:
   - **Host:** `ftpupload.net`
   - **Usuario** y **Contraseña:** los del paso 2.
3. A la derecha, entra a `htdocs/`.
4. A la izquierda, descomprime el ZIP localmente y arrastra **el contenido** de la carpeta (no la carpeta padre) a `htdocs/`.
5. Espera ~30 segundos.

### 4.3. Verificar la subida

Recarga la vista de `htdocs/`. Debes ver algo como:

```
admin/   config/   controllers/   models/   views/   public/
index.php   buscar.php   catalogo.php   cotizar.php   login.php   logout.php
schema.sql   .env.example   .htaccess
composer.json   DEPLOY.md   deploy/
```

> 💡 Los archivos con punto al inicio (`.env.example`, `.htaccess`, `.gitignore`) se muestran; si no los ves, en el File Manager activa **«Settings → Show hidden files»**.

---

## 5. Importar el esquema de la base de datos

> 📦 **El archivo a importar es `schema.sql`** (es el único archivo SQL del proyecto y contiene todas las tablas + datos de demostración).

1. En el panel de InfinityFree, ve a **«MySQL Databases»**.
2. Clic en **«phpMyAdmin»** junto a tu base de datos.
3. Inicia sesión con tu **MySQL Username** y **MySQL Password** (del paso 3).
4. En el panel izquierdo, **selecciona tu base de datos**.
5. Ve a la pestaña **«Importar»** (Import).
6. Clic en **«Seleccionar archivo»** y elige **`schema.sql`**.
7. **Formato:** SQL.
8. Clic en **«Continuar»**.
9. Si todo va bien verás un mensaje verde y las **5 tablas** en el panel izquierdo:
   `clientes`, `tecnicos`, `productos`, `proyectos`, `proyecto_items`.

### ¿Qué contiene `schema.sql`?

| Tabla | Registros de ejemplo | Propósito |
|---|---|---|
| `clientes` | 3 clientes con DNI y teléfono | Base para cotizaciones |
| `tecnicos` | 2 técnicos (uno activo por defecto) | Asignación a proyectos |
| `productos` | 8 productos (4 domótica + 4 tradicional) | Catálogo público y stock |
| `proyectos` | 4 proyectos (uno por cada estado) | Pipeline comercial |
| `proyecto_items` | 11 ítems distribuidos | Detalle de cada proyecto |

Puedes borrar o modificar estos registros desde el panel admin cuando quieras — son solo datos de demostración para que el sistema se vea funcional desde el primer minuto.

---

## 6. Configurar el archivo `.env`

> 🔐 **El archivo `.env` contiene las credenciales reales de la base de datos** y **NO está incluido en el ZIP** (lo excluye `.gitignore` por seguridad). Debes crearlo manualmente en el servidor.

### 6.1. Localizar la plantilla `.env.example`

En `htdocs/` ya está el archivo **`.env.example`** (plantilla sin credenciales reales). Ábrelo con el editor del File Manager para ver el formato esperado:

```ini
DB_HOST=localhost
DB_NAME=domotica_electricidad
DB_USER=root
DB_PASSWORD=
DB_CHARSET=utf8mb4
```

### 6.2. Crear el archivo `.env`

El File Manager de InfinityFree **no permite editar archivos con punto al inicio** (los considera binarios). Por eso:

1. Abre **File Manager** → entra a `htdocs/`.
2. Clic en **«New File»** (arriba a la derecha).
3. Nombre: **`.env`** (con punto al inicio — el sistema lo acepta como archivo nuevo).
4. Ábrelo con **«Edit»** y pega esto, **reemplazando con los datos del paso 3**:

```ini
DB_HOST=sqlXXX.infinityfree.com
DB_NAME=if0_XXXXX_db_domotica
DB_USER=if0_XXXXX
DB_PASSWORD=la_contraseña_que_creaste_en_el_paso_3
DB_CHARSET=utf8mb4
```

> ⚠️ **Cuidado con los typos.** Un error muy común es escribir la letra `o` en lugar del cero `0` en el prefijo (ej. `ifo_` en vez de `if0_`). Revisa dos veces.

5. **Guarda** el archivo.

### 6.3. Verificar que `.env` no es público

Entra a `https://tu-dominio.infinityfreeapp.com/.env` desde el navegador.

- ✅ Debe responder **403 Forbidden** (lo bloquea el `.htaccess`).
- ❌ Si ves el contenido del archivo, **bórralo del servidor de inmediato** y avísale al dueño del proyecto: hubo una falla de seguridad.

---

## 7. Probar el sitio

1. Abre tu navegador y entra a tu URL:
   ```
   https://tu-proyecto.infinityfreeapp.com/
   ```
2. Debes ver la página principal con el hero, los servicios y el **catálogo con 8 productos**.
3. Prueba los enlaces: **Inicio, Buscar, Catálogo, Cotizar**.
4. Entra al panel admin: `https://tu-proyecto.infinityfreeapp.com/admin/login.php`
   - **Usuario:** `admin`
   - **Contraseña:** `admin123`
5. Desde el panel deberías poder crear/editar proyectos y productos.

> 💡 **Recomendación:** cambia la contraseña del admin desde el panel apenas puedas. Las credenciales por defecto son solo para la primera prueba.

---

## 8. Estructura final del proyecto desplegado

```
htdocs/
├── index.php               ← página principal
├── buscar.php              ← buscador público de productos
├── catalogo.php            ← catálogo público
├── cotizar.php             ← formulario de cotización
├── login.php / logout.php  ← autenticación admin
├── admin/                  ← panel de administración
│   ├── login.php
│   ├── productos.php
│   ├── proyectos.php
│   └── auth_check.php
├── config/
│   ├── database.php        ← lee credenciales de .env automáticamente
│   └── auth.php
├── controllers/   models/   views/    ← (placeholders vacíos del esqueleto MVC)
├── public/                 ← assets locales (CSS, JS, imágenes)
├── schema.sql              ← ÚNICO archivo SQL (tablas + datos de demo)
├── .env                    ← CREDENCIALES REALES — nunca compartir
├── .env.example            ← plantilla (sí está en el repo)
├── .htaccess               ← bloquea .env, activa gzip, etc.
├── composer.json           ← dependencias declaradas (PHP >= 8.0, PDO, mbstring)
├── DEPLOY.md               ← esta guía
└── deploy/
    ├── build.sh            ← genera dist/domotica-electricidad.zip
    └── setup-lamp.sh       ← script alternativo para VPS Ubuntu
```

---

## 9. Problemas frecuentes

| Síntoma | Causa probable | Solución |
|---|---|---|
| «Error de conexión a la base de datos. Por favor, verifique la configuración del servidor.» | `.env` mal escrito, credenciales incorrectas, o typo (letra `o` vs cero `0` en el prefijo) | Vuelve al paso 6 y compara carácter por carácter con los datos del paso 3 |
| phpMyAdmin muestra «No se han encontrado tablas en la base de datos» | No importaste `schema.sql` o se importó en otra BD | Repite el paso 5 asegurándote de tener seleccionada tu BD en el panel izquierdo |
| Página en blanco sin error visible | Error fatal de PHP | Revisa **«Error Log»** en el panel de InfinityFree |
| `404 Not Found` al entrar a `/admin/login.php` | Subiste la carpeta padre en vez de su contenido a `htdocs/` | Mueve los archivos directamente a `htdocs/` (no debe haber una subcarpeta intermedia) |
| Estilos sin cargar (se ve sin formato) | El navegador bloquea CDNs o no hay internet | Verifica tu conexión. Los assets de Bootstrap vienen por CDN |
| `500 Internal Server Error` | `.htaccess` con directivas no soportadas por LiteSpeed | Renombra temporalmente `.htaccess` a `.htaccess.bak` y prueba |
| FileZilla: «Connection timed out» | Firewall local o credenciales FTP mal escritas | Revisa usuario/contraseña; desactiva firewall temporalmente |
| «Upload & Unzip» extrae pero faltan archivos | El ZIP excede ~10 MB | Sube por FTP con FileZilla (sección 4.2) |
| El ZIP se extrae a `htdocs/domotica-electricidad/` (una carpeta extra) | Comprimiste la carpeta padre en vez de su contenido | Re-comprime seleccionando el **contenido** de la carpeta, no la carpeta padre |
| `/.env` muestra el archivo en vez de 403 | El `.htaccess` no se subió o no se aplicó | Verifica que `.htaccess` esté en `htdocs/` y que LiteSpeed lo esté leyendo |
| «Access denied for user» al entrar al sitio | Mezclaste credenciales de otro hosting o de XAMPP | Revisa que las 4 variables del `.env` correspondan al hosting actual |

---

## 10. Límites del hosting gratuito

| Recurso | Límite | ¿Suficiente para este proyecto? |
|---|---|---|
| Ancho de banda mensual | 50 GB | ✅ Sobra (~100 KB por visita) |
| Espacio en disco | 5 GB | ✅ El proyecto pesa ~100 KB |
| PHP | 8.0+ | ✅ Compatible |
| MySQL/MariaDB | Incluido | ✅ |
| HTTPS | Incluido | ✅ |
| Inactividad | Suspende si nadie visita por ~1 semana | ⚠️ Entra al menos 1 vez por semana |

---

## 11. Mantenimiento y baja del servicio

### Durante el curso (~1 mes)

- Entra al sitio **al menos una vez por semana** para evitar que lo suspendan por inactividad.
- Si ves algún error, revisa **«Error Log»** en el panel de InfinityFree.

### Cuando termine el curso

1. Entra a **app.infinityfree.com** → **«Accounts»**.
2. Selecciona tu cuenta → **«Delete Account»**.
3. Eso libera el subdominio y la base de datos.

---

**¿Listo?** Si seguiste todos los pasos, tu proyecto debería estar en línea y funcional. Si algo falla, revisa la [sección 9](#9-problemas-frecuentes) y el **Error Log** del panel. 🚀