# API de Agenda UTP

API REST propia, escrita en PHP, que intercambia información en **JSON** y trabaja con la entidad principal del sistema: **eventos**.

- **URL base:** `http://localhost/agenda-utp/public/api`
- **Formato:** JSON en UTF-8. Las peticiones con cuerpo (`POST`, `PUT`) deben llevar la cabecera `Content-Type: application/json`.
- **Fechas:** se envían como `"2027-01-10 14:00:00"` o `"2027-01-10T14:00"` y se devuelven en ISO 8601 con zona horaria (`"2027-01-10T14:00:00-05:00"`).
- **Pruebas:** colección de Postman en `docs/AgendaUTP.postman_collection.json` (21 peticiones, 41 pruebas automáticas).

## Resumen de endpoints

| Método | Ruta | Propósito | Autenticación |
|---|---|---|---|
| `GET` | `/eventos.php` | Listar eventos (con filtros) | No |
| `GET` | `/eventos.php?id={id}` | Consultar un evento | No (los borradores, solo admin) |
| `POST` | `/eventos.php` | Crear un evento | Administrador |
| `PUT` | `/eventos.php?id={id}` | Actualizar un evento | Administrador |
| `DELETE` | `/eventos.php?id={id}` | Eliminar o desactivar un evento | Administrador |
| `POST` | `/sesion.php` | Iniciar sesión | No |
| `GET` | `/sesion.php` | Consultar la sesión actual | Sesión iniciada |
| `DELETE` | `/sesion.php` | Cerrar sesión | No |

## Autenticación y autorización

La API usa la **misma sesión que la aplicación web**: una cookie `agenda_utp_sesion` (HttpOnly, SameSite=Lax).

1. Se inicia sesión con `POST /sesion.php`. La respuesta incluye la cookie de sesión.
2. Las siguientes peticiones envían esa cookie automáticamente (el navegador y Postman lo hacen solos).
3. Crear, actualizar y eliminar exigen una sesión de **administrador**:
   - Sin sesión → **401** `no_autenticado`
   - Con sesión de usuario normal → **403** `sin_permiso`

La API **nunca** devuelve contraseñas ni hashes. Los permisos se verifican en el servidor en cada petición.

**Protección contra CSRF:** las operaciones que modifican datos solo aceptan cuerpos `application/json`. Un formulario HTML de otro sitio no puede enviar ese tipo de contenido, y una petición `fetch` desde otro dominio requiere una verificación previa (CORS) que esta API no autoriza. Además, la cookie es `SameSite=Lax`.

## Formato de las respuestas

**Éxito:**
```json
{ "datos": { ... } }                       // un registro
{ "total": 8, "datos": [ { ... }, ... ] }  // una colección
```

**Error** (siempre con la misma estructura):
```json
{
  "error": {
    "codigo": "validacion",
    "mensaje": "Hay datos inválidos o incompletos.",
    "detalles": { "cupo": "Indica un número entre 1 y 1000." }
  }
}
```
`detalles` aparece solo en los errores de validación e indica el problema de cada campo.

## Códigos HTTP

| Código | Significado | Cuándo ocurre |
|---|---|---|
| **200** OK | Éxito | Consultas, actualización, inicio de sesión, desactivación |
| **201** Created | Recurso creado | `POST /eventos.php` correcto (incluye la cabecera `Location`) |
| **204** No Content | Éxito sin cuerpo | Evento eliminado; sesión cerrada |
| **400** Bad Request | Petición mal formada | `id` no numérico; JSON con errores de sintaxis |
| **401** Unauthorized | Sin identificar | No hay sesión; credenciales incorrectas |
| **403** Forbidden | Sin permiso | Usuario normal intenta crear, editar o eliminar |
| **404** Not Found | No existe | Evento inexistente, o borrador consultado por un no administrador |
| **405** Method Not Allowed | Método no válido en esa ruta | p. ej. `PATCH` o `PUT` sin `id` (incluye la cabecera `Allow`) |
| **415** Unsupported Media Type | Cuerpo que no es JSON | Falta `Content-Type: application/json` |
| **422** Unprocessable Entity | Datos inválidos | Falla la validación (campos vacíos, fechas, cupo, etc.) |
| **500** Internal Server Error | Error inesperado | Fallo interno; se registra en el log sin exponer detalles |

## Objeto Evento

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | entero | Identificador |
| `titulo` | texto | Máx. 150 caracteres |
| `descripcion` | texto | Mín. 20 caracteres |
| `tipo` | texto | `taller`, `clase`, `charla` o `evento` |
| `categoria` | objeto | `{ "id": 1, "nombre": "Tecnología" }` |
| `facilitador` | texto | Máx. 120 caracteres |
| `lugar` | texto | Máx. 150 caracteres |
| `modalidad` | texto | `presencial`, `virtual` o `hibrida` |
| `fecha_inicio`, `fecha_fin`, `fecha_limite_inscripcion` | texto ISO 8601 | Con zona horaria |
| `cupo` | entero | 1 a 1000 |
| `inscritos` | entero | Inscripciones activas (inscrito + asistió) |
| `cupos_disponibles` | entero | `cupo − inscritos` |
| `estado_inscripcion` | texto | `abierto`, `lleno`, `cerrado`, `finalizado` o `no_disponible` |
| `publicado`, `activo` | booleano | Visibilidad del evento |
| `imagen` | texto o null | Ruta de la imagen, si tiene |
| `enlace` | texto | Ruta de la página de detalle |

---

## GET `/eventos.php`: listar eventos

Devuelve los eventos **publicados, activos y no finalizados**, ordenados por fecha de inicio.

**Parámetros de consulta (todos opcionales):**

| Parámetro | Tipo | Ejemplo | Descripción |
|---|---|---|---|
| `q` | texto | `python` | Busca en título, descripción y facilitador |
| `categoria` | entero | `1` | Id de la categoría |
| `tipo` | texto | `charla` | Tipo de evento |
| `desde` | fecha `AAAA-MM-DD` | `2026-12-15` | Eventos que empiezan desde ese día |
| `todos` | `1` | `1` | **Solo administrador:** incluye borradores y desactivados (ignora los demás filtros) |

Los valores inválidos se ignoran (por ejemplo, `categoria=abc`).

**Ejemplo:** `GET /eventos.php?tipo=charla`

**Respuesta 200:**
```json
{
  "total": 2,
  "datos": [
    {
      "id": 2,
      "titulo": "Charla: Inteligencia Artificial hoy",
      "descripcion": "Panorama actual de la inteligencia artificial...",
      "tipo": "charla",
      "categoria": { "id": 1, "nombre": "Tecnología" },
      "facilitador": "Dra. Laura Méndez",
      "lugar": "Auditorio Central",
      "modalidad": "presencial",
      "fecha_inicio": "2026-12-16T10:00:00-05:00",
      "fecha_fin": "2026-12-16T12:00:00-05:00",
      "fecha_limite_inscripcion": "2026-12-15T23:59:00-05:00",
      "cupo": 3,
      "inscritos": 3,
      "cupos_disponibles": 0,
      "estado_inscripcion": "lleno",
      "publicado": true,
      "activo": true,
      "imagen": null,
      "enlace": "/agenda-utp/public/evento.php?id=2"
    }
  ]
}
```

## GET `/eventos.php?id={id}`: consultar un evento

**Ejemplo:** `GET /eventos.php?id=1` → **200** con `{ "datos": { ...evento... } }`

**Errores:**
- **400** `id_invalido`: `?id=abc`
- **404** `no_encontrado`: el evento no existe, o es un borrador o está desactivado y quien consulta no es administrador.

## POST `/eventos.php`: crear un evento

**Requiere:** sesión de administrador y `Content-Type: application/json`.

**Cuerpo:**
```json
{
  "titulo": "Hackathon UTP 2027",
  "descripcion": "Competencia de programación de 24 horas por equipos.",
  "tipo": "evento",
  "categoria_id": 1,
  "facilitador": "Capítulo estudiantil de computación",
  "lugar": "Lobby del Edificio 3",
  "modalidad": "presencial",
  "fecha_inicio": "2027-01-10 10:00:00",
  "fecha_fin": "2027-01-10 12:00:00",
  "fecha_limite_inscripcion": "2027-01-09 23:59:00",
  "cupo": 50,
  "publicado": true
}
```

**Reglas de validación** (las mismas del formulario del administrador):
- `titulo`, `facilitador` y `lugar` son obligatorios, con su longitud máxima.
- `descripcion` tiene al menos 20 caracteres.
- `tipo`, `modalidad` y `categoria_id` deben ser valores existentes (la categoría, activa).
- `fecha_fin` es posterior a `fecha_inicio`; `fecha_limite_inscripcion` es igual o anterior a `fecha_inicio`; un evento nuevo empieza en el futuro.
- `cupo` es un entero entre 1 y 1000.
- `publicado` es opcional (por defecto `false`, es decir, borrador).
- Cualquier otro campo (`id`, `activo`, `inscritos`…) se **ignora**.

**Respuesta 201:** cabecera `Location: /agenda-utp/public/api/eventos.php?id=12` y el evento creado en `datos`.

**Errores:** 401, 403, 415, 400 (JSON mal formado) y **422**:
```json
{
  "error": {
    "codigo": "validacion",
    "mensaje": "Hay datos inválidos o incompletos.",
    "detalles": {
      "titulo": "Este campo es obligatorio.",
      "tipo": "Selecciona un tipo válido: taller, clase, charla, evento.",
      "fecha_inicio": "Indica una fecha y hora válidas.",
      "cupo": "Indica un número entre 1 y 1000."
    }
  }
}
```

## PUT `/eventos.php?id={id}`: actualizar un evento

**Requiere:** sesión de administrador. Reemplaza **todos** los campos editables: se envía el mismo cuerpo que en `POST`.

Reglas adicionales:
- El cupo **no puede ser menor que los inscritos actuales** (422 con `detalles.cupo`).
- Un evento existente puede tener fechas pasadas, para corregir datos históricos.
- La imagen actual se conserva (las imágenes se gestionan desde el panel web).

**Respuesta 200:** el evento actualizado en `datos`.
**Errores:** 400, 401, 403, **404**, 415, 422.

## DELETE `/eventos.php?id={id}`: eliminar o desactivar

**Requiere:** sesión de administrador. Aplica la regla **RN-05**:

| Situación | Resultado | Código |
|---|---|---|
| El evento **no tiene** inscripciones | Se **elimina** | **204** (sin cuerpo) |
| El evento **tiene** inscripciones (en cualquier estado) | Se **desactiva** para conservar el historial | **200** |

**Respuesta 200 (desactivado):**
```json
{
  "mensaje": "El evento tiene inscripciones registradas: se desactivó en lugar de eliminarse (RN-05).",
  "datos": { "id": 1, "activo": false, "...": "..." }
}
```
**Errores:** 400, 401, 403, 404.

## POST `/sesion.php`: iniciar sesión

**Cuerpo:** `{ "email": "admin@utp.ac.pa", "password": "Admin123!" }`

**Respuesta 200:**
```json
{ "datos": { "id": 1, "nombre": "Administrador Agenda UTP", "email": "admin@utp.ac.pa", "rol": "admin" } }
```
**Errores:** **401** `credenciales_invalidas` (mismo mensaje si el correo no existe o la contraseña es incorrecta), 422 (faltan datos), 415, 400.

## GET `/sesion.php` y DELETE `/sesion.php`

- `GET` → **200** con el usuario de la sesión, o **401** si no hay sesión.
- `DELETE` → **204**: cierra la sesión.

---

## Cómo probar la API

### Con Postman (recomendado)
1. Instala **Postman** para escritorio (la versión web no puede acceder a `localhost` sin su agente).
2. **Import** → selecciona `docs/AgendaUTP.postman_collection.json`.
3. Si tu carpeta no es `agenda-utp`, edita la variable de colección `baseUrl`.
4. Clic derecho en la colección → **Run collection** → **Run**. Las 21 peticiones se ejecutan en orden y las 41 pruebas deben salir en verde.

La colección empieza cerrando la sesión, crea un evento de prueba y lo elimina al final, así que puede ejecutarse varias veces sin alterar los datos de demostración.

### Desde el navegador
Las consultas `GET` se pueden abrir directamente:
- `http://localhost/agenda-utp/public/api/eventos.php`
- `http://localhost/agenda-utp/public/api/eventos.php?id=1`
- `http://localhost/agenda-utp/public/api/eventos.php?id=999` (error 404)

### Consumo desde la aplicación
La página **Eventos** (`public/eventos.php`) consume `GET /eventos.php` con `fetch()` desde `public/js/catalogo.js`: al escribir en el buscador o cambiar un filtro, la lista se actualiza sin recargar la página.

## Limitaciones conocidas
- Las imágenes de los eventos no se suben por la API; se gestionan desde el panel web.
- No hay paginación: la colección devuelve todos los resultados (adecuado para el volumen del proyecto).
- No hay límite de intentos de inicio de sesión.
