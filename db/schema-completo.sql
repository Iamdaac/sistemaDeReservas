-- ============================================================
--  TRIMLY SaaS · Esquema SQL Server Completo y Unificado
--  Ejecutar en orden
-- ============================================================

-- ── 1. Barberías (manejadas por Super Admin) ─────────────────
CREATE TABLE barberias (
    id               INT IDENTITY(1,1) PRIMARY KEY,
    nombre           NVARCHAR(150)  NOT NULL,
    slug             NVARCHAR(100)  NOT NULL UNIQUE,   -- usado en URL: /reserva?b=slug
    email            NVARCHAR(255)  NOT NULL,
    telefono         NVARCHAR(30)   NULL,
    direccion        NVARCHAR(300)  NULL,
    logo_url         NVARCHAR(500)  NULL,
    plan             NVARCHAR(20)   NOT NULL DEFAULT 'basico',  -- basico|pro|premium
    estado           NVARCHAR(20)   NOT NULL DEFAULT 'activo',  -- activo|inactivo|suspendido
    fecha_vencimiento DATE          NULL,
    fecha_registro   DATETIME       NOT NULL DEFAULT GETDATE()
);

-- ── 2. Admin super (Trimly) ──────────────────────────────────
CREATE TABLE admins_super (
    id             INT IDENTITY(1,1) PRIMARY KEY,
    nombre         NVARCHAR(150)  NOT NULL,
    email          NVARCHAR(255)  NOT NULL UNIQUE,
    password_hash  NVARCHAR(255)  NOT NULL,
    fecha_registro DATETIME       NOT NULL DEFAULT GETDATE()
);

-- ── 3. Usuarios admin por barbería ───────────────────────────
--    rol: admin_barberia (dueño/admin) | barbero (opera el panel de barbero)
CREATE TABLE usuarios_admin (
    id            INT IDENTITY(1,1) PRIMARY KEY,
    barberia_id   INT            NOT NULL REFERENCES barberias(id) ON DELETE CASCADE,
    nombre        NVARCHAR(150)  NOT NULL,
    email         NVARCHAR(255)  NOT NULL UNIQUE,
    password_hash NVARCHAR(255)  NOT NULL,
    rol           NVARCHAR(30)   NOT NULL DEFAULT 'barbero',  -- admin_barberia | barbero
    estado        NVARCHAR(20)   NOT NULL DEFAULT 'activo',
    fecha_registro DATETIME      NOT NULL DEFAULT GETDATE()
);

-- ── 4. Barberos de cada barbería ─────────────────────────────
CREATE TABLE barberos (
    id           INT IDENTITY(1,1) PRIMARY KEY,
    barberia_id  INT            NOT NULL REFERENCES barberias(id) ON DELETE CASCADE,
    nombre       NVARCHAR(150)  NOT NULL,
    especialidad NVARCHAR(200)  NULL,
    foto_url     NVARCHAR(500)  NULL,
    estado       NVARCHAR(20)   NOT NULL DEFAULT 'activo'
);

-- ── 5. Servicios de cada barbería ────────────────────────────
CREATE TABLE servicios (
    id          INT IDENTITY(1,1) PRIMARY KEY,
    barberia_id INT            NOT NULL REFERENCES barberias(id) ON DELETE CASCADE,
    nombre      NVARCHAR(150)  NOT NULL,
    precio      DECIMAL(8,2)   NOT NULL,
    duracion_min INT           NOT NULL DEFAULT 30,
    activo      BIT            NOT NULL DEFAULT 1
);

-- ── 6. Usuarios clientes (Google OAuth) ──────────────────────
CREATE TABLE usuarios (
    id             INT IDENTITY(1,1) PRIMARY KEY,
    email          NVARCHAR(255) NOT NULL UNIQUE,
    nombre         NVARCHAR(255) NULL,
    google_id      NVARCHAR(255) NOT NULL UNIQUE,
    fecha_registro DATETIME      NOT NULL DEFAULT GETDATE()
);

-- ── 7. Reservas ──────────────────────────────────────────────
CREATE TABLE reservas (
    id            INT IDENTITY(1,1) PRIMARY KEY,
    barberia_id   INT            NOT NULL REFERENCES barberias(id),
    usuario_id    INT            NULL REFERENCES usuarios(id),
    nombre        NVARCHAR(100)  NOT NULL,
    correo        NVARCHAR(255)  NOT NULL,
    telefono      NVARCHAR(30)   NOT NULL,
    servicio      NVARCHAR(100)  NOT NULL,
    barbero       NVARCHAR(100)  NOT NULL,
    barbero_id    INT            NULL REFERENCES barberos(id),
    servicio_id   INT            NULL REFERENCES servicios(id),
    fecha         DATE           NOT NULL,
    hora          TIME           NOT NULL,
    estado        NVARCHAR(20)   NOT NULL DEFAULT 'pendiente',  -- pendiente|confirmada|cancelada|completada
    notas         NVARCHAR(500)  NULL,
    fecha_creacion DATETIME      NOT NULL DEFAULT GETDATE()
);

-- ── 8. Pagos ─────────────────────────────────────────────────
CREATE TABLE pagos (
    id          INT IDENTITY(1,1) PRIMARY KEY,
    barberia_id INT            NOT NULL REFERENCES barberias(id),
    monto       DECIMAL(10,2)  NOT NULL,
    plan        NVARCHAR(20)   NOT NULL,
    estado      NVARCHAR(20)   NOT NULL DEFAULT 'pendiente',  -- pendiente|verificado|rechazado
    fecha_pago  DATETIME       NOT NULL DEFAULT GETDATE()
);

-- ── Índices ───────────────────────────────────────────────────
CREATE INDEX idx_reservas_barberia  ON reservas(barberia_id);
CREATE INDEX idx_reservas_fecha     ON reservas(fecha);
CREATE INDEX idx_reservas_barbero   ON reservas(barbero_id);
CREATE INDEX idx_barberos_barberia  ON barberos(barberia_id);
CREATE INDEX idx_servicios_barberia ON servicios(barberia_id);

-- ── Insertar Super Admin inicial ─────────────────────────────
-- Password: Admin123! → generar hash con generar_hash.php
-- INSERT INTO admins_super (nombre, email, password_hash)
-- VALUES ('Super Admin', 'admin@trimly.com', '<hash_aqui>');
