# Guía de Despliegue — Domótica & Electricidad

> **Duración objetivo:** ~1 mes (suficiente para presentar el curso).
> **Costo:** $0 USD. No requiere tarjeta de crédito.
> **Hosting elegido:** [InfinityFree](https://www.infinityfree.com/) (LiteSpeed + MySQL + PHP 8).

Esta guía te lleva **de cero a producción** en aproximadamente 30–45 minutos, incluso si nunca has desplegado un proyecto PHP.

> 💡 **Truco rápido:** El File Manager de InfinityFree tiene **«Upload & Unzip»** en la barra lateral izquierda. Si comprimes el proyecto en un ZIP y lo subes con esa opción, se extrae solo en `htdocs/`. Es el método más rápido si el ZIP pesa menos de ~5 MB.

---

## 0. Prerrequisitos

- Una cuenta de correo electrónico válida (Gmail, Outlook, etc.).
- Un navegador moderno (Chrome, Firefox, Edge).
- (Opcional) **[FileZilla](https://filezilla-project.org/)** — solo si el ZIP falla y necesitas subir por FTP.

---

## 1. Crear la cuenta en InfinityFree

1. Ve a **https://www.infinityfree.com/** y haz clic en **«Sign Up»** (arriba a la derecha).
2. Completa el formulario:
   - **Email**: tu correo.
   - **Password**: una contraseña fuerte.
3. Confirma desde el correo de verificación que te llega a tu bandeja.
4. Inicia sesión en **https://app.infinityfree.com/** → ya tienes acceso al panel de cliente.

---

## 2. Crear la cuenta de hosting gratuita

1. Dentro del panel de InfinityFree, ve a **«Accounts»** (menú izquierdo).
2. Haz clic en **«Create Account»**.
3. Configura:
   - **Subdomain**: elige un nombre, por ejemplo:
     `domotica-electricidad.infinityfreeapp.com`
     *Este será tu URL pública del proyecto.*
   - **Account Label**: cualquier nombre para identificarlo (ej. `domotica`).
4. Haz clic en **«Create»**.
5. Espera unos minutos a que se aprovisione (1–3 minutos, recibirás un correo).

> **📝 Apunta en un bloc de notas los datos del hosting** (los verás en el panel):
> - **FTP Hostname** (ej. `ftpupload.net`)
> - **FTP Username**
> - **FTP Password**
> - **Directorio remoto** (siempre `htdocs`)

---

## 3. Crear la base de datos MySQL

1. En el panel, ve a **«MySQL Databases»**.
2. Haz clic en **«Create New Database»**.
3. El sistema te asignará un prefijo (ej. `if0_42463486_`). Anota todo:
   - **MySQL Hostname** (ej. `sql206.infinityfree.com`)
   - **MySQL Username** (ej. `if0_42463486`)
   - **MySQL Database Name** (ej. `if0_42463486_db_domoeectri`)
   - **MySQL Password** (la que tú elijas — *guárdala, no se puede recuperar*)

> ⚠️ Guarda esa contraseña AHORA. InfinityFree no la vuelve a mostrar.

---

## 4. Subir el proyecto al hosting (ZIP + Upload & Unzip)

### 4.1. Descargar el proyecto y generar el ZIP

Si aún no lo tienes, clónalo desde GitHub y comprímelo:

```bash
git clone https://github.com/IsakNav/Domotica-Electricidad.git
cd Domotica-Electricidad
bash deploy/build.sh
```

Esto crea `dist/domotica-electricidad.zip` (~64 KB) sin la carpeta `.git`, sin `.env`, y sin los scripts de despliegue.

> 💡 **Si no tienes Git ni bash** (por ejemplo, estás en Windows sin WSL), puedes comprimir manualmente: selecciona **el contenido** de la carpeta del proyecto (no la carpeta padre), botón derecho → **«Comprimir» / «Send to → ZIP»**. El archivo `.env` no debe incluirse.

### 4.2. Limpiar la carpeta `htdocs` del hosting

1. Ve al panel de InfinityFree → **«File Manager»** (icono de carpeta).
2. Entra a la carpeta **`htdocs`**.
3. **Borra** cualquier archivo por defecto (`default.php`, `index.html`, `404.html`, etc.).
   - Selecciónalo → botón **«Delete»** arriba a la derecha.

### 4.3. Subir y extraer el ZIP

1. En el panel izquierdo del File Manager, busca la sección **«QUICK ACCESS»** → **«Upload & Unzip»** (icono de una nube con flecha).
   - Si no la ves a la primera, está bajo el menú desplegable **«⋮»** o como botón en la parte superior.
2. Clic en **«Upload & Unzip»** → selecciona el archivo **`domotica-electricidad.zip`** desde tu PC.
3. Cuando termine la subida, el sistema preguntará **«Where do you want to extract?»**:
   - Deja la ruta **`/htdocs/`** tal cual.
   - Clic en **«Extract»**.
4. Espera unos segundos. El ZIP se extrae y `htdocs/` queda poblado con todos los archivos.

### 4.4. Verificar

Recarga la vista de `htdocs/`. Deberías ver:

```
admin/  config/  controllers/  models/  views/  public/
index.php  buscar.php  catalogo.php  cotizar.php  login.php  logout.php
schema.sql  schema_clean.sql  .env.example  .htaccess
composer.json  .gitignore  .gitattributes  DEPLOY.md  deploy/
```

> 💡 Los archivos que empiezan con punto (`.env.example`, `.htaccess`, etc.) se muestran; si no los ves, en el File Manager activa **«Settings → Show hidden files»**.

### 4.5. Si el método ZIP falla (plan B: FileZilla)

Si «Upload & Unzip» da error o no aparece la opción, usa el método tradicional por FTP:

1. Descarga e instala **[FileZilla](https://filezilla-project.org/)**.
2. Conéctate al hosting (datos del paso 2):
   - **Host**: `ftpupload.net`
   - **Usuario** y **Contraseña**: los del paso 2.
3. Entra a `htdocs/` a la derecha y arrastra el **contenido** de la carpeta descomprimida del ZIP (no la carpeta padre).
4. Espera ~30 segundos a que suba.

---

## 5. Importar el esquema de la base de datos

1. En el panel de InfinityFree, ve a **«MySQL Databases»** → clic en **«phpMyAdmin»** junto a tu base de datos.
2. Inicia sesión con tu **MySQL Username** y **MySQL Password** (del paso 3).
3. En el panel izquierdo, **selecciona tu base de datos**.
4. Ve a la pestaña **«Importar»** (Import).
5. Haz clic en **«Seleccionar archivo»** y elige **`schema_clean.sql`** (NO uses `schema.sql` porque contiene `CREATE DATABASE` que fallará aquí).
6. **Formato**: SQL.
7. Clic en **«Continuar»** / **«Import»**.
8. Si todo va bien verás un mensaje verde y las 5 tablas en el panel izquierdo:
   `clientes`, `tecnicos`, `productos`, `proyectos`, `proyecto_items`.

---

## 6. Crear el archivo `.env` con tus credenciales

1. Abre el panel **File Manager** de InfinityFree (o usa FileZilla).
2. Dentro de `htdocs/`, crea un archivo nuevo llamado **`.env`** (con el punto al inicio).
3. Pega esto, reemplazando con los datos del paso 3:

```ini
DB_HOST=sql206.infinityfree.com
DB_NAME=if0_42463486_db_domoeectri
DB_USER=if0_42463486
DB_PASSWORD=tu_password_real_aqui
DB_CHARSET=utf8mb4
```

4. Guarda el archivo.
5. Verifica que NO sea público: entra a `https://tu-dominio.infinityfreeapp.com/.env` → debe dar **403 Forbidden** (lo bloquea el `.htaccess`).

---

## 7. Probar el sitio

1. Abre tu navegador y entra a tu URL:
   ```
   https://domotica-electricidad.infinityfreeapp.com/
   ```
2. Debes ver la página principal con el hero, los servicios y el catálogo con 8 productos.
3. Prueba los enlaces: **Inicio, Buscar, Catálogo, Cotizar**.
4. Entra al panel admin: `https://tu-dominio.../admin/login.php`
   - **Usuario:** `admin`
   - **Contraseña:** `admin123`
5. Desde el panel deberías poder crear/editar proyectos y productos.

---

## 8. Estructura esperada después del despliegue

```
htdocs/
├── index.php               ← página principal
├── buscar.php
├── catalogo.php
├── cotizar.php
├── login.php
├── logout.php
├── admin/                  ← panel admin
│   ├── login.php
│   ├── productos.php
│   ├── proyectos.php
│   └── auth_check.php
├── config/
│   ├── database.php        ← lee de .env automáticamente
│   └── auth.php
├── controllers/
├── models/
├── views/
├── public/                 ← assets locales
│   └── assets/
├── schema.sql              ← versión completa (para XAMPP / hosting propio)
├── schema_clean.sql        ← versión "limpia" para phpMyAdmin de hosting
├── .env                    ← CREDENCIALES REALES — NO compartir
├── .env.example            ← plantilla (sí está en el repo)
├── .htaccess               ← bloquea .env, activa gzip, etc.
├── .gitignore
├── .gitattributes
├── composer.json
├── DEPLOY.md               ← este archivo
└── deploy/
    ├── build.sh            ← genera dist/domotica-electricidad.zip
    └── setup-lamp.sh       ← script para Ubuntu (Oracle Cloud / VPS)
```

---

## 9. Problemas frecuentes

| Síntoma | Causa probable | Solución |
|---|---|---|
| «Error de conexión a la base de datos» | `.env` mal escrito o credenciales incorrectas | Vuelve al paso 6 y verifica host/user/password |
| Página en blanco | Error de PHP | Revisa el panel de InfinityFree → **«Error Log»** |
| `404 Not Found` en `/admin/login.php` | Subiste la carpeta padre, no su contenido | Mueve los archivos directamente a `htdocs/` |
| Estilos sin cargar | El navegador bloquea CDNs | Verifica tu conexión a Internet |
| `500 Internal Server Error` | El `.htaccess` tiene directivas no soportadas | Borra temporalmente el `.htaccess` y prueba |
| FileZilla: «Connection timed out» | Firewall local o datos FTP mal escritos | Revisa usuario/contraseña y desactiva firewall temporalmente |
| «Upload & Unzip» extrae pero faltan archivos | El ZIP excede el límite del File Manager (10 MB) | Sube por FTP con FileZilla (sección 4.5) |
| El ZIP se extrae a `htdocs/domotica-electricidad/` (una carpeta extra) | Comprimiste la carpeta padre en vez de su contenido | Re-comprime seleccionando el CONTENIDO de la carpeta, no la carpeta |

---

## 10. Límites del hosting gratuito (durante el mes del curso)

- ✅ **50 GB** de ancho de banda mensual (más que suficiente).
- ✅ **5 GB** de espacio en disco (el proyecto pesa ~100 KB).
- ✅ PHP 8.0+, MySQL/MariaDB, HTTPS incluido.
- ⚠️ **Inactividad**: si nadie visita el sitio por mucho tiempo, el hosting puede suspenderlo — entra al menos una vez por semana.

---

## 11. ¿Cuándo termine el curso?

1. Entra a **app.infinityfree.com** → **«Accounts»**.
2. Selecciona tu cuenta → **«Delete Account»**.
3. Eso libera el subdominio y la base de datos.

---

**¡Listo!** Tu proyecto debería estar en línea. Si algo falla, revisa los logs y la sección 9. Suerte con la entrega. 🚀