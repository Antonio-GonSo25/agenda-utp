# Agenda UTP

Portal web de talleres, clases extracurriculares, charlas y eventos de la
Universidad Tecnológica de Panamá, con inscripción en línea.

Proyecto semestral de **Ingeniería Web** — Facultad de Ingeniería de Sistemas
Computacionales. *Proyecto académico: no es un sitio oficial de la UTP.*

---

## Funcionalidades

**Usuario (estudiante)**
- Registro con correo institucional `@utp.ac.pa` e inicio de sesión.
- Catálogo de eventos con búsqueda y filtros en vivo (consume la API JSON).
- Detalle del evento con cupos disponibles en tiempo real.
- Inscripción y cancelación (hasta 24 h antes del inicio).
- *Mis inscripciones*: próximas e historial (inscrito, cancelado, asistió).
- Perfil: editar datos y cambiar contraseña.

**Administrador**
- Panel con cifras generales.
- CRUD de eventos (con imagen de portada), publicar / despublicar,
  desactivar / reactivar.
- CRUD de categorías.
- Lista de inscritos por evento y registro de asistencia.

**API REST (JSON)**: `api/eventos.php` y `api/sesion.php`.
Documentación completa en [`docs/API.md`](docs/API.md).

### Reglas de negocio

| Código | Regla |
|---|---|
| RN-01 | No se puede superar el cupo de un evento (bloqueo `SELECT … FOR UPDATE` en una transacción). |
| RN-02 | Un usuario no puede inscribirse dos veces al mismo evento (`UNIQUE` + reactivación de la inscripción cancelada). |
| RN-03 | No se aceptan inscripciones después de la fecha límite. |
| RN-04 | Solo se puede cancelar hasta 24 horas antes del inicio. |
| RN-05 | Un evento con inscripciones no se borra: se desactiva para conservar el historial. |
| RN-06 | Solo se pueden registrar correos `@utp.ac.pa`. |

---

## Tecnologías

- **Frontend:** HTML5, CSS3 (diseño adaptable con *media queries*), JavaScript (`fetch`, sin librerías).
- **Backend:** PHP 8 (sin framework), arquitectura en capas: controladores de página → controladores → modelos → vistas.
- **Base de datos:** MySQL 8 / MariaDB 10.4+ con PDO y consultas preparadas.
- **Pruebas de la API:** Postman (colección incluida) / Newman.

---

## Requisitos

- **XAMPP** 8.x (o Laragon / WAMP) con Apache, **PHP 8.0 o superior** y MySQL/MariaDB.
- Extensiones de PHP: `pdo_mysql`, `fileinfo`, `mbstring` (vienen activas en XAMPP).
- Navegador moderno (Chrome, Edge o Firefox).
- Opcional: **Postman** para ejecutar las pruebas de la API.

---

## Instalación

### 1. Copiar el proyecto

Descomprime el proyecto en la carpeta pública de Apache, de modo que quede así:

```
C:\xampp\htdocs\agenda-utp\
├── app\
├── config\
├── docs\
├── public\
├── database.sql
└── README.md
```

### 2. Crear la base de datos

1. Inicia **Apache** y **MySQL** desde el panel de XAMPP.
2. Abre **phpMyAdmin** (<http://localhost/phpmyadmin>) → pestaña **Importar**.
3. Selecciona `database.sql` y pulsa **Importar**.

El script crea la base `agenda_utp`, sus 4 tablas, la vista `v_eventos` y los
datos de demostración. Las fechas de los eventos se calculan a partir del día
de la importación, así que siempre hay eventos próximos, uno lleno, uno con la
inscripción cerrada, uno ya realizado, etc.

> Volver a importar `database.sql` borra los datos y deja la demo como recién instalada.

### 3. Crear el usuario de la aplicación

La aplicación no usa `root`: se conecta con un usuario que solo tiene permisos
sobre `agenda_utp`. En phpMyAdmin → pestaña **SQL**, ejecuta (cambia la contraseña):

```sql
CREATE USER IF NOT EXISTS 'agenda_app'@'localhost' IDENTIFIED BY 'cambia_esta_clave';
GRANT SELECT, INSERT, UPDATE, DELETE ON agenda_utp.* TO 'agenda_app'@'localhost';
FLUSH PRIVILEGES;
```

### 4. Configurar la conexión

1. En la carpeta `config/`, copia `config.example.php` y renombra la copia a **`config.php`**.
2. Edita `config.php` y escribe la contraseña que usaste en el paso anterior:

```php
'pass' => 'cambia_esta_clave',
```

Si instalaste el proyecto en otra carpeta, ajusta también `'url'`
(ruta de `public/` vista desde el navegador; por defecto `/agenda-utp/public`).

> `config.php` contiene credenciales: **no se incluye en la entrega ni en el repositorio** (está en `.gitignore`).

### 5. Abrir la aplicación

<http://localhost/agenda-utp/public/>

---

## Cuentas de demostración

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@utp.ac.pa` | `Admin123!` |
| Usuario | `ana.perez@utp.ac.pa` | `Usuario123!` |
| Usuario | `carlos.rodriguez@utp.ac.pa` | `Usuario123!` |
| Usuario | `maria.gonzalez@utp.ac.pa` | `Usuario123!` |
| Usuario | `luis.herrera@utp.ac.pa` | `Usuario123!` |
| Usuario | `sofia.morales@utp.ac.pa` | `Usuario123!` |

También puedes crear una cuenta nueva desde **Crear nueva cuenta** (correo `@utp.ac.pa`).

### Casos preparados en los datos de demostración

| Evento | Para probar |
|---|---|
| Charla: Inteligencia Artificial hoy | Evento **lleno** (cupo 3) → RN-01 |
| Taller de fotografía con celular | **Inscripción cerrada** → RN-03 |
| Charla: Cómo preparar tu currículum | Empieza en menos de 24 h → no se puede cancelar (RN-04) |
| Introducción a Git y GitHub | Evento **finalizado**, con asistencia registrada |
| Francés básico | **Borrador** (solo lo ve el administrador) |
| Taller de robótica con Arduino | **Desactivado** (RN-05) |

---

## Estructura del proyecto

```
agenda-utp/
├── app/                      Código PHP (no accesible desde el navegador: .htaccess)
│   ├── bootstrap.php         Configuración, sesión, autoload y manejo de errores
│   ├── core/                 Database (PDO), Auth, Api y funciones auxiliares
│   ├── models/               Acceso a datos: Usuario, Evento, Categoria, Inscripcion
│   ├── controllers/          Lógica de negocio y validación (web y API)
│   └── views/                Plantillas HTML (layout, auth, eventos, admin…)
├── config/
│   ├── config.example.php    Configuración de ejemplo (sin credenciales)
│   └── config.php            Configuración real (se crea en la instalación)
├── docs/
│   ├── API.md                Documentación de la API
│   └── AgendaUTP.postman_collection.json
├── public/                   Única carpeta pública
│   ├── *.php                 Páginas del sitio (controladores de página)
│   ├── admin/                Páginas del administrador
│   ├── api/                  Endpoints de la API (eventos.php, sesion.php)
│   ├── css/  js/  img/
│   └── uploads/eventos/      Imágenes subidas (se bloquea la ejecución de PHP)
├── database.sql              Script de la base de datos + datos de demostración
└── README.md
```

Cada página de `public/` carga `app/bootstrap.php` y llama a un controlador;
el controlador usa los modelos (consultas con PDO) y muestra una vista.

---

## API

| Método | Ruta | Descripción | Acceso |
|---|---|---|---|
| GET | `api/eventos.php` | Lista de eventos publicados (filtros `q`, `categoria`, `tipo`, `desde`) | Público |
| GET | `api/eventos.php?id={id}` | Un evento | Público |
| POST | `api/eventos.php` | Crear evento | Administrador |
| PUT | `api/eventos.php?id={id}` | Actualizar evento | Administrador |
| DELETE | `api/eventos.php?id={id}` | Eliminar (o desactivar si tiene inscripciones) | Administrador |
| GET | `api/sesion.php` | Usuario de la sesión actual | Con sesión |
| POST | `api/sesion.php` | Iniciar sesión | Público |
| DELETE | `api/sesion.php` | Cerrar sesión | Con sesión |

La pantalla **Eventos** (`public/eventos.php` + `public/js/catalogo.js`) consume
`GET api/eventos.php` con `fetch` para filtrar sin recargar la página.

Detalles, ejemplos y códigos de respuesta: [`docs/API.md`](docs/API.md).

---

## Pruebas de la API con Postman

1. Abre Postman → **Import** → selecciona `docs/AgendaUTP.postman_collection.json`.
2. Verifica la variable de colección `baseUrl`:
   `http://localhost/agenda-utp/public/api`
3. Clic en los **⋯** de la colección → **Run** → **Run Agenda UTP - API de eventos**.

Resultado esperado: **21 peticiones, 41 pruebas aprobadas, 0 fallidas.**
La colección deja la base de datos como estaba (borra el evento que crea).

Desde la terminal, con Newman:

```bash
newman run docs/AgendaUTP.postman_collection.json
```

---

## Seguridad implementada

- Contraseñas con `password_hash` / `password_verify` (bcrypt).
- Consultas preparadas de PDO en todas las consultas (contra inyección SQL).
- Escape de salida con `htmlspecialchars` en las vistas y `textContent` en JavaScript (contra XSS).
- Token CSRF en todos los formularios; la API exige `Content-Type: application/json`.
- Regeneración del id de sesión al iniciar sesión; cookie `HttpOnly` y `SameSite=Lax`.
- Autorización en el servidor (rol de administrador) y consultas atadas al usuario de la sesión (contra IDOR).
- Subida de imágenes validada por su contenido real, con nombre aleatorio y sin ejecución de PHP en `uploads/`.
- `app/` y `config/` bloqueadas desde el navegador con `.htaccess`.

---

## Solución de problemas

| Problema | Solución |
|---|---|
| "Falta config/config.php" | Copia `config.example.php` como `config.php` (paso 4). |
| `Access denied for user 'agenda_app'` | La contraseña de `config.php` no coincide con la del paso 3; vuelve a ejecutar ese SQL. |
| Estilos o enlaces rotos | El valor `'url'` de `config.php` no coincide con la carpeta donde instalaste el proyecto. |
| La API responde 401 en Postman | Ejecuta primero la petición **10 Iniciar sesión como admin**. |
| No aparecen eventos próximos | Vuelve a importar `database.sql`: las fechas se recalculan desde ese día. |
