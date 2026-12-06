-- =====================================================================
-- Agenda UTP — Portal de talleres y eventos
-- Script de creación de la base de datos + datos de demostración
-- Compatible con MySQL 8.0+ y MariaDB 10.4+ (XAMPP / Laragon)
--
-- Las fechas de los eventos se calculan a partir del día en que se
-- ejecuta el script (CURDATE / NOW), así la demo siempre tiene eventos
-- próximos, uno lleno, uno cerrado, uno pasado, etc.
--
-- Cuentas de demostración:
--   Administrador: admin@utp.ac.pa        / Admin123!
--   Usuario:       ana.perez@utp.ac.pa    / Usuario123!
--   (los demás usuarios también usan Usuario123!)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS agenda_utp
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE agenda_utp;

SET NAMES utf8mb4;

DROP VIEW  IF EXISTS v_eventos;
DROP TABLE IF EXISTS inscripciones;
DROP TABLE IF EXISTS eventos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;

-- ---------------------------------------------------------------------
-- Usuarios (visitantes registrados y administradores)
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre          VARCHAR(100) NOT NULL,
  email           VARCHAR(150) NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,
  facultad        VARCHAR(100) NULL,
  rol             ENUM('usuario','admin') NOT NULL DEFAULT 'usuario',
  activo          TINYINT(1) NOT NULL DEFAULT 1,
  creado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_email (email)                       -- RF-03: correo único
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Categorías de eventos
-- ---------------------------------------------------------------------
CREATE TABLE categorias (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre       VARCHAR(80) NOT NULL,
  descripcion  VARCHAR(255) NULL,
  activo       TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categorias_nombre (nombre)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Eventos (entidad principal del CRUD y de la API)
-- ---------------------------------------------------------------------
CREATE TABLE eventos (
  id                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo                    VARCHAR(150) NOT NULL,
  descripcion               TEXT NOT NULL,
  tipo                      ENUM('taller','clase','charla','evento') NOT NULL,
  categoria_id              INT UNSIGNED NOT NULL,
  facilitador               VARCHAR(120) NOT NULL,
  lugar                     VARCHAR(150) NOT NULL,
  modalidad                 ENUM('presencial','virtual','hibrida') NOT NULL DEFAULT 'presencial',
  fecha_inicio              DATETIME NOT NULL,
  fecha_fin                 DATETIME NOT NULL,
  fecha_limite_inscripcion  DATETIME NOT NULL,
  cupo                      INT UNSIGNED NOT NULL,
  imagen                    VARCHAR(255) NULL,
  publicado                 TINYINT(1) NOT NULL DEFAULT 0,
  activo                    TINYINT(1) NOT NULL DEFAULT 1,   -- RN-05: se desactiva, no se borra
  creado_en                 DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_eventos_catalogo (publicado, activo, fecha_inicio),
  CONSTRAINT fk_eventos_categoria
    FOREIGN KEY (categoria_id) REFERENCES categorias (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_eventos_cupo   CHECK (cupo > 0),
  CONSTRAINT chk_eventos_fechas CHECK (fecha_fin > fecha_inicio),
  CONSTRAINT chk_eventos_limite CHECK (fecha_limite_inscripcion <= fecha_inicio)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Inscripciones (proceso de negocio: relaciona Usuario y Evento)
-- La clave única (usuario_id, evento_id) garantiza RN-02 a nivel de BD.
-- Si un usuario cancela y vuelve a inscribirse, el backend reactiva la
-- misma fila (estado = 'inscrito') en lugar de crear otra.
-- ---------------------------------------------------------------------
CREATE TABLE inscripciones (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id         INT UNSIGNED NOT NULL,
  evento_id          INT UNSIGNED NOT NULL,
  fecha_inscripcion  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado             ENUM('inscrito','cancelado','asistio') NOT NULL DEFAULT 'inscrito',
  actualizado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inscripcion_usuario_evento (usuario_id, evento_id),
  KEY idx_inscripciones_evento_estado (evento_id, estado),
  CONSTRAINT fk_inscripciones_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_inscripciones_evento
    FOREIGN KEY (evento_id) REFERENCES eventos (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Vista de apoyo: evento + nombre de categoría + inscritos + cupos libres
-- (cuenta como ocupado todo lo que no esté cancelado)
-- ---------------------------------------------------------------------
CREATE VIEW v_eventos AS
SELECT
  e.*,
  c.nombre AS categoria_nombre,
  (SELECT COUNT(*) FROM inscripciones i
     WHERE i.evento_id = e.id AND i.estado IN ('inscrito','asistio')) AS inscritos,
  -- CAST a SIGNED: cupo es UNSIGNED y, si un admin baja el cupo por debajo
  -- de los inscritos, la resta daría negativo y MariaDB lanzaría error 1690
  CAST(e.cupo AS SIGNED) - (SELECT COUNT(*) FROM inscripciones i
     WHERE i.evento_id = e.id AND i.estado IN ('inscrito','asistio')) AS cupos_disponibles
FROM eventos e
JOIN categorias c ON c.id = e.categoria_id;

-- =====================================================================
-- DATOS DE DEMOSTRACIÓN
-- =====================================================================

-- Contraseñas: Admin123! (admin) y Usuario123! (resto), con password_hash()
INSERT INTO usuarios (id, nombre, email, password_hash, facultad, rol) VALUES
(1, 'Administrador Agenda UTP', 'admin@utp.ac.pa',
    '$2y$10$rUgaynzVKVharZNlxUjJcePrvwb2EuSagyuBKi82wxn5bddj7mDU.', NULL, 'admin'),
(2, 'Ana Pérez',        'ana.perez@utp.ac.pa',
    '$2y$10$kkxzET53VAtW.G8UQrXuG.H91U9vqARkA2WFZHqnDCfbrsYGtcCSO', 'Ingeniería de Sistemas Computacionales', 'usuario'),
(3, 'Carlos Rodríguez', 'carlos.rodriguez@utp.ac.pa',
    '$2y$10$kkxzET53VAtW.G8UQrXuG.H91U9vqARkA2WFZHqnDCfbrsYGtcCSO', 'Ingeniería Eléctrica', 'usuario'),
(4, 'María González',   'maria.gonzalez@utp.ac.pa',
    '$2y$10$kkxzET53VAtW.G8UQrXuG.H91U9vqARkA2WFZHqnDCfbrsYGtcCSO', 'Ingeniería Civil', 'usuario'),
(5, 'Luis Herrera',     'luis.herrera@utp.ac.pa',
    '$2y$10$kkxzET53VAtW.G8UQrXuG.H91U9vqARkA2WFZHqnDCfbrsYGtcCSO', 'Ingeniería Industrial', 'usuario'),
(6, 'Sofía Morales',    'sofia.morales@utp.ac.pa',
    '$2y$10$kkxzET53VAtW.G8UQrXuG.H91U9vqARkA2WFZHqnDCfbrsYGtcCSO', 'Ingeniería Mecánica', 'usuario');

INSERT INTO categorias (id, nombre, descripcion) VALUES
(1, 'Tecnología',             'Programación, herramientas digitales e innovación'),
(2, 'Idiomas',                'Clases y clubes de conversación en otros idiomas'),
(3, 'Arte y cultura',         'Fotografía, teatro, música y expresión artística'),
(4, 'Deportes y bienestar',   'Actividades físicas, torneos y salud'),
(5, 'Desarrollo profesional', 'Empleabilidad, liderazgo y habilidades blandas');

-- Escenarios que cubren los datos:
--   #1  próximo, con cupos                      → inscripción normal (RF-06)
--   #2  próximo, LLENO (cupo 3, 3 inscritos)    → RN-01
--   #4  inscripción CERRADA (límite ya pasó)    → RN-03
--   #6  evento PASADO con asistencia marcada    → RF-11
--   #8  NO publicado (borrador)                 → no aparece en el catálogo
--   #10 empieza en < 24 h, Ana inscrita         → RN-04 (no puede cancelar)
--   #11 DESACTIVADO con historial               → RN-05
INSERT INTO eventos
  (id, titulo, descripcion, tipo, categoria_id, facilitador, lugar, modalidad,
   fecha_inicio, fecha_fin, fecha_limite_inscripcion, cupo, imagen, publicado, activo)
VALUES
(1, 'Taller de Python desde cero',
    'Aprende los fundamentos de Python: variables, condicionales, ciclos y funciones, con ejercicios prácticos. No se requiere experiencia previa.',
    'taller', 1, 'Ing. Roberto Sánchez', 'Laboratorio 3-201, Edificio 3', 'presencial',
    TIMESTAMP(CURDATE() + INTERVAL 7 DAY, '14:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 7 DAY, '17:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '23:59:00'),
    30, NULL, 1, 1),

(2, 'Charla: Inteligencia Artificial hoy',
    'Panorama actual de la inteligencia artificial, sus aplicaciones en la ingeniería y los retos éticos que plantea.',
    'charla', 1, 'Dra. Laura Méndez', 'Auditorio Central', 'presencial',
    TIMESTAMP(CURDATE() + INTERVAL 10 DAY, '10:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 10 DAY, '12:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 9 DAY, '23:59:00'),
    3, NULL, 1, 1),

(3, 'Inglés conversacional B1',
    'Clases semanales para practicar la conversación en inglés en un ambiente relajado. Nivel intermedio.',
    'clase', 2, 'Lic. Daniel Brown', 'Microsoft Teams', 'virtual',
    TIMESTAMP(CURDATE() + INTERVAL 14 DAY, '18:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 14 DAY, '19:30:00'),
    TIMESTAMP(CURDATE() + INTERVAL 12 DAY, '23:59:00'),
    20, NULL, 1, 1),

(4, 'Taller de fotografía con celular',
    'Composición, luz y edición básica para tomar mejores fotos con tu teléfono.',
    'taller', 3, 'Lic. Patricia Vega', 'Salón 1-105, Edificio 1', 'presencial',
    TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '15:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '17:00:00'),
    TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '23:59:00'),
    15, NULL, 1, 1),

(5, 'Torneo de ajedrez interfacultades',
    'Torneo abierto a estudiantes de todas las facultades. Sistema suizo a 5 rondas.',
    'evento', 4, 'Club de Ajedrez UTP', 'Lobby del Edificio 3', 'presencial',
    TIMESTAMP(CURDATE() + INTERVAL 21 DAY, '09:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 21 DAY, '16:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 18 DAY, '23:59:00'),
    32, NULL, 1, 1),

(6, 'Introducción a Git y GitHub',
    'Control de versiones desde la terminal: commits, ramas, fusiones y trabajo colaborativo en GitHub.',
    'taller', 1, 'Ing. Andrés Ríos', 'Laboratorio 3-105, Edificio 3', 'presencial',
    TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '14:00:00'),
    TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '17:00:00'),
    TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '23:59:00'),
    25, NULL, 1, 1),

(7, 'Taller de improvisación teatral',
    'Juegos y técnicas de improvisación para ganar confianza al hablar en público.',
    'taller', 3, 'Grupo de Teatro UTP', 'Salón 3-402, Edificio 3', 'presencial',
    TIMESTAMP(CURDATE() + INTERVAL 12 DAY, '16:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 12 DAY, '18:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 10 DAY, '23:59:00'),
    18, NULL, 1, 1),

(8, 'Francés básico',
    'Primer nivel de francés: saludos, presentaciones y vocabulario cotidiano.',
    'clase', 2, 'Lic. Claire Dubois', 'Salón 2-210, Edificio 2', 'hibrida',
    TIMESTAMP(CURDATE() + INTERVAL 30 DAY, '17:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 30 DAY, '18:30:00'),
    TIMESTAMP(CURDATE() + INTERVAL 27 DAY, '23:59:00'),
    25, NULL, 0, 1),

(9, 'Yoga para estudiantes',
    'Sesión de yoga para reducir el estrés en época de exámenes. Trae ropa cómoda y una toalla.',
    'clase', 4, 'Instructora Carmen Ortiz', 'Gimnasio UTP', 'presencial',
    TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '07:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '08:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 4 DAY, '23:59:00'),
    20, NULL, 1, 1),

(10, 'Charla: Cómo preparar tu currículum',
    'Consejos prácticos para redactar un currículum y un perfil de LinkedIn que llamen la atención de los reclutadores.',
    'charla', 5, 'Oficina de Bolsa de Trabajo UTP', 'Salón de Conferencias, Edificio 1', 'presencial',
    NOW() + INTERVAL 12 HOUR,
    NOW() + INTERVAL 14 HOUR,
    NOW() + INTERVAL 6 HOUR,
    40, NULL, 1, 1),

(11, 'Taller de robótica con Arduino',
    'Taller cancelado por falta de equipos. Se conserva para mantener el historial de inscripciones.',
    'taller', 1, 'Ing. Miguel Torres', 'Laboratorio de Electrónica', 'presencial',
    TIMESTAMP(CURDATE() + INTERVAL 20 DAY, '14:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 20 DAY, '17:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 18 DAY, '23:59:00'),
    15, NULL, 1, 0);

INSERT INTO inscripciones (usuario_id, evento_id, fecha_inscripcion, estado) VALUES
-- #1 Python: dos inscritos y una cancelación
(2, 1, NOW() - INTERVAL 2 DAY, 'inscrito'),
(3, 1, NOW() - INTERVAL 1 DAY, 'inscrito'),
(6, 1, NOW() - INTERVAL 3 DAY, 'cancelado'),
-- #2 IA: cupo 3 completo (Ana NO está inscrita → al intentarlo verá "Evento lleno")
(3, 2, NOW() - INTERVAL 4 DAY, 'inscrito'),
(4, 2, NOW() - INTERVAL 3 DAY, 'inscrito'),
(5, 2, NOW() - INTERVAL 2 DAY, 'inscrito'),
-- #3 Inglés
(4, 3, NOW() - INTERVAL 1 DAY, 'inscrito'),
-- #4 Fotografía (se inscribió antes del cierre)
(4, 4, NOW() - INTERVAL 5 DAY, 'inscrito'),
-- #6 Git (pasado): dos asistieron, uno no
(2, 6, NOW() - INTERVAL 12 DAY, 'asistio'),
(3, 6, NOW() - INTERVAL 11 DAY, 'asistio'),
(5, 6, NOW() - INTERVAL 10 DAY, 'inscrito'),
-- #10 CV (empieza en < 24 h): Ana inscrita, ya no puede cancelar
(2, 10, NOW() - INTERVAL 1 DAY, 'inscrito'),
-- #11 Robótica (desactivado): inscripción cancelada al desactivarlo
(5, 11, NOW() - INTERVAL 6 DAY, 'cancelado');
