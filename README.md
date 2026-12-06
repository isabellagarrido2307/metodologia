# MediPortal

MediPortal es un sistema web de gestión pediátrica desarrollado en **PHP + MySQL** para el registro y seguimiento de pacientes, representantes, historiales clínicos, antecedentes médicos y control de vacunación. La aplicación está orientada al uso por personal pediátrico (pediatras) y centraliza en un solo lugar la información clínica básica del paciente.

Este README describe en detalle el funcionamiento del sistema, sus módulos, la estructura de datos, los flujos principales y la organización del código.

---

## Tabla de contenido

1. [Descripción general](#descripción-general)
2. [Tecnologías y dependencias](#tecnologías-y-dependencias)
3. [Estructura del proyecto](#estructura-del-proyecto)
4. [Instalación y configuración](#instalación-y-configuración)
5. [Base de datos](#base-de-datos)
6. [Módulos del sistema](#módulos-del-sistema)
   - [1. Acceso y autenticación](#1-acceso-y-autenticación)
   - [2. Panel principal (Dashboard)](#2-panel-principal-dashboard)
   - [3. Gestión de pacientes](#3-gestión-de-pacientes)
   - [4. Expediente del paciente](#4-expediente-del-paciente)
   - [5. Antecedentes médicos](#5-antecedentes-médicos)
   - [6. Historiales clínicos / Consultas](#6-historiales-clínicos--consultas)
   - [7. Vacunación](#7-vacunación)
   - [8. Configuración de cuenta](#8-configuración-de-cuenta)
   - [9. Ayuda](#9-ayuda)
   - [10. Descarga/impresión de expediente](#10-descargaimpresión-de-expediente)
7. [Componentes reutilizables](#componentes-reutilizables)
8. [Procedimientos backend (actions)](#procedimientos-backend-actions)
9. [Utilidades compartidas](#utilidades-compartidas)
10. [Comportamientos y validaciones importantes](#comportamientos-y-validaciones-importantes)
11. [Observaciones técnicas](#observaciones-técnicas)

---

## Descripción general

MediPortal permite:

- Iniciar sesión y registrar cuentas de pediatras.
- Registrar pacientes pediátricos junto con los datos de su representante.
- Consultar un listado de pacientes con búsqueda, ordenamiento y filtros.
- Ver el expediente clínico completo de un paciente.
- Registrar y editar antecedentes médicos (alergias, condiciones críticas, condiciones comunes, grupo sanguíneo y otros antecedentes personalizados).
- Registrar y editar consultas médicas.
- Registrar y editar dosis de vacunas.
- Consultar el esquema de vacunación recomendado y ampliar el catálogo de vacunas.
- Visualizar alertas de próximas dosis o refuerzos vencidos.
- Descargar/imprimir el expediente médico en PDF.
- Actualizar el perfil profesional y la contraseña del pediatra.

El sistema usa una interfaz web con Bootstrap 5, iconos de Bootstrap Icons, tipografía Montserrat y mensajes de retroalimentación con SweetAlert (a través de mensajes guardados en sesión).

---

## Tecnologías y dependencias

### Backend
- **PHP** (aplicación server-side, sin framework).
- **MySQL / MariaDB** (base de datos relacional).
- Extensión **mysqli** para conexión y consultas.

### Frontend
- **Bootstrap 5.3.3** (CSS y JS por CDN).
- **Bootstrap Icons 1.11.3** (CDN).
- **Google Fonts: Montserrat**.
- **SweetAlert2** (usado por las vistas para mostrar mensajes de sesión; la alerta se dispara desde `mostrar_alerta_swal()` cuando existe `$_SESSION['swal_message']`).
- **html2pdf.js 0.10.1** (CDN) para generar el PDF del expediente.

### Entorno
- Funciona en entornos tipo LAMP/WAMP/Laragon.
- El proyecto está preparado para ejecutarse en una carpeta servida por Apache (ej. `C:\laragon\www\metodologia`).

---

## Estructura del proyecto

```text
metodologia/
├── Index.php                       # Pantalla de inicio de sesión
├── registro.php                    # Registro de pediatras
├── dashboard.php                   # Panel principal
├── pacientes.php                   # Listado y gestión de pacientes
├── nuevo_paciente.php              # Formulario de registro de paciente
├── ver_paciente.php                # Expediente clínico del paciente
├── historiales.php                 # Listado global de consultas/historiales
├── vacunacion.php                  # Módulo de vacunación
├── configuracion.php               # Perfil y contraseña del pediatra
├── ayuda.php                       # Guía de uso del sistema
├── descargar_expediente.php        # Vista imprimible/descargable del expediente
├── README.md
├── database/
│   └── mediportal.sql              # Script de creación de BD, tablas y datos semilla
├── procedures/                     # Lógica backend / acciones POST-GET
│   ├── bddConexion.php             # Conexión mysqli
│   ├── utilidades.php              # Funciones helper compartidas
│   ├── buscarPediatra.php          # Login
│   ├── registroPediatra.php        # Registro de pediatra
│   ├── cerrarSesion.php            # Cierre de sesión
│   ├── registrarPaciente.php        # Alta de paciente + representante + antecedentes
│   ├── actualizarPaciente.php      # Edición de datos del paciente/representante
│   ├── actualizarAntecedentes.php  # Actualización de antecedentes
│   ├── guardarConsulta.php         # Alta de consulta
│   ├── actualizarConsulta.php      # Edición de consulta
│   ├── guardarVacuna.php           # Alta de dosis de vacuna
│   ├── actualizarVacuna.php        # Edición de dosis de vacuna
│   ├── guardarEsquemaVacuna.php    # Alta de vacuna en el esquema/catálogo
│   ├── actualizarPerfil.php        # Actualización de perfil/contraseña
│   └── registroPediatra - copia.php# Copia de archivo (no usada por el flujo principal)
├── templates/                      # Componentes reutilizables de interfaz
│   ├── header.php                  # Head HTML, CSS y dependencias
│   ├── sidebar.php                 # Menú lateral + menú móvil + script de comportamiento
│   ├── busqueda_superior.php       # Buscador superior con sugerencias
│   ├── selector_paciente.php       # Selector de paciente con autocompletado
│   ├── selector_vacuna.php         # Selector de vacuna con autocompletado
│   ├── modal_antecedentes.php      # Modal de antecedentes médicos
│   ├── modal_editar_paciente.php   # Modal de edición de paciente
│   ├── modal_editar_consulta.php   # Modal de edición de consulta
│   └── modal_editar_vacuna.php     # Modal de edición de vacuna
├── styles/
│   ├── Index.css                   # Estilos de login
│   ├── registro.css                # Estilos de registro
│   ├── dashboard.css               # Estilos generales del panel/módulos
│   └── pacientes.css               # Estilos de pacientes
└── img/
    ├── medi_logo.svg               # Logo del sistema
    └── login-bg-pediatrico.jpg     # Recurso gráfico
```

---

## Instalación y configuración

### 1. Requisitos
- PHP 8.x recomendado (el código usa funciones modernas como `str_starts_with`, `match`, nullsafe/coalesce y tipado en funciones).
- MySQL/MariaDB.
- Servidor web Apache (Laragon, XAMPP, WAMP o similar).

### 2. Copiar el proyecto
Colocar la carpeta del proyecto dentro del directorio público del servidor web.

Ejemplo con Laragon:
```text
C:\laragon\www\metodologia
```

### 3. Crear la base de datos
Importar el script:

```sql
database/mediportal.sql
```

Esto crea la base de datos `mediportal`, sus tablas, relaciones y datos semilla.

### 4. Configurar la conexión
Revisar credenciales en `procedures/bddConexion.php`:

```php
$usuario = 'root';
$clave = '';
$db = 'mediportal';
$host = 'localhost';
```

Ajustar estos valores según el entorno local.

### 5. Iniciar la aplicación
Abrir en el navegador la URL correspondiente al proyecto, por ejemplo:

```text
http://localhost/metodologia/Index.php
```

### 6. Acceso inicial
El script SQL incluye pediatras de ejemplo (con contraseñas hasheadas). También se puede crear una cuenta nueva desde `registro.php`.

> Nota: el sistema usa hashes de contraseña (`password_hash` / `password_verify`). Si existieran contraseñas heredadas en texto plano, el login contempla compatibilidad temporal y las rehashea al iniciar sesión.

---

## Base de datos

Script principal: `database/mediportal.sql`

### Tablas principales

#### `representantes`
Almacena al responsable del paciente.
- `id` (PK)
- `nombre`, `apellido`
- `cedula` (única)
- `parentesco`
- `direccion`
- `telefono`
- `created_at`

#### `pacientes`
Almacena la ficha base del paciente.
- `id` (PK)
- `uid_nfc` (único, opcional)
- `primer_nombre`, `segundo_nombre`, `primer_apellido`, `segundo_apellido`
- `fecha_nacimiento`
- `sexo` (`Masculino` / `Femenino`)
- `lugar_nacimiento`
- `representante_id` (FK -> `representantes.id`)
- `activo` (1 activo / 0 inactivo)
- `created_at`

#### `cat_antecedentes`
Catálogo de antecedentes médicos.
- `id` (PK)
- `categoria` (`Perinatal`, `Patológico`, `Familiar`, `Alérgico`)
- `nombre_antecedente`
- `es_critico` (1 crítico/emergencia, 0 común/estándar)

#### `paciente_antecedentes`
Relación paciente ↔ antecedente.
- `id` (PK)
- `paciente_id` (FK -> `pacientes.id`, cascade)
- `antecedente_id` (FK -> `cat_antecedentes.id`)
- `observacion_corta` (se usa para marcar "Otro antecedente" o guardar observación corta)

#### `pediatras`
Usuarios del sistema.
- `id_pediatra` (PK)
- `nombres`, `apellidos`
- `cedula` (única)
- `mpps` (único)
- `colegio_medico`
- `especialidad` (por defecto: `Pediatría y Puericultura`)
- `email` (único)
- `password` (hash)
- `telefono`
- `activo`
- `created_at`

#### `consultas`
Historial clínico/consultas.
- `id_consulta` (PK)
- `paciente_id` (FK -> `pacientes.id`, cascade)
- `id_pediatra` (FK -> `pediatras.id_pediatra`)
- `fecha_hora`
- `motivo_consulta`
- `peso`, `talla`
- `circunferencia_cefalica` (opcional)
- `examen_fisico`
- `diagnostico`
- `indicaciones_tratamiento`

#### `vacunas`
Dosis aplicadas/registradas por paciente.
- `id_vacuna` (PK)
- `paciente_id` (FK -> `pacientes.id`, cascade)
- `id_pediatra` (FK -> `pediatras.id_pediatra`, nullable, `SET NULL` al eliminar pediatra)
- `nombre_vacuna`
- `dosis`
- `fecha_aplicacion`
- `proxima_dosis` (nullable)
- `lote`
- `observaciones`
- `created_at`

#### `esquema_vacunacion`
Catálogo/referencia del esquema recomendado.
- `id_esquema` (PK)
- `nombre` (único)
- `edad_recomendada`
- `descripcion`
- `created_at`

### Datos semilla incluidos
El SQL incluye:
- Catálogo inicial de antecedentes (críticos y comunes).
- Pediatras de ejemplo.
- Representantes y pacientes de ejemplo.
- Antecedentes asignados de ejemplo.
- Una vacuna de ejemplo.
- Esquema de vacunación recomendado inicial.

### Nota sobre el script SQL
El archivo `database/mediportal.sql` contiene, además de la creación principal, bloques adicionales `CREATE TABLE IF NOT EXISTS` para `cat_antecedentes`, `paciente_antecedentes` y `consultas` al final del script. Conviene revisar/normalizar el script si se va a usar como fuente única en despliegues automatizados.

---

## Módulos del sistema

## 1. Acceso y autenticación

### 1.1 Inicio de sesión (`Index.php`)
**Objetivo:** permitir el acceso de pediatras al sistema.

**Elementos principales:**
- Formulario de acceso con:
  - Cédula (`Cedula`)
  - Contraseña (`password`)
- Botón para mostrar/ocultar contraseña.
- Enlace a registro de cuenta (`registro.php`).
- Mensaje visual de error cuando existe alerta en sesión.

**Flujo:**
1. El formulario envía `POST` a `procedures/buscarPediatra.php`.
2. El backend busca el pediatra por cédula.
3. Verifica la contraseña con `verificar_password()`.
4. Si la contraseña es válida:
   - Guarda en sesión: `id_pediatra`, `cedula`, `nombre`.
   - Si el hash es antiguo o la contraseña estaba en texto plano heredado, la rehashea.
   - Redirige a `dashboard.php`.
5. Si falla, guarda un `swal_message` de error y regresa a `Index.php`.

### 1.2 Registro de pediatra (`registro.php`)
**Objetivo:** crear cuentas de pediatras.

**Campos del formulario:**
- Nombres
- Apellidos
- Cédula de identidad
- Nro. de registro MPPS
- Colegio médico (opcional)
- Especialidad (valor por defecto: `Pediatría y Puericultura`, solo lectura)
- Correo electrónico
- Teléfono de contacto
- Contraseña (con botón mostrar/ocultar)

**Procesamiento (`procedures/registroPediatra.php`):**
- Valida campos obligatorios.
- Verifica duplicados por cédula o email.
- Hashea la contraseña con `hashear_password()`.
- Inserta el pediatra con `activo = 1`.
- Muestra mensaje de éxito y redirige al login.

### 1.3 Cierre de sesión (`procedures/cerrarSesion.php`)
- Ejecuta `session_destroy()`.
- Redirige a `Index.php`.

### 1.4 Estado de sesión en la interfaz
- El sidebar muestra el acceso a "Cerrar Sesión".
- `configuracion.php` valida la sesión activa (`$_SESSION['id_pediatra']`): si no hay sesión, muestra un mensaje para iniciar sesión.

---

## 2. Panel principal (Dashboard)

**Archivo:** `dashboard.php`  
**Sección de menú:** Inicio

### Funciones del módulo
- Mostrar resumen operativo del sistema.
- Presentar métricas rápidas.
- Mostrar calendario de eventos clínicos.
- Listar pacientes recientes.
- Mostrar alertas de vacunación (próximas o vencidas).

### Indicadores / tarjetas
- **Pacientes activos:** total de pacientes con `activo = 1`.
- **Total consultas:** cantidad de registros en `consultas` (si la tabla existe).
- **Dosis registradas:** total de vacunas registradas (si la tabla existe).
- **Vacunas por revisar:** dosis cuya `proxima_dosis` es menor o igual a 30 días desde hoy (incluye vencidas).

### Calendario clínico
El dashboard construye una estructura de eventos por fecha (`$eventos_calendario`) con:
- **Consultas:** fecha/hora, paciente, motivo y diagnóstico.
- **Vacunas aplicadas:** fecha de aplicación, paciente, vacuna y dosis.
- **Próximas dosis:** fecha programada y estado textual.

Esto permite visualizar actividad clínica en una vista mensual/interactiva dentro del panel.

### Pacientes más recientes
Consulta los últimos 5 pacientes registrados (`ORDER BY created_at DESC LIMIT 5`) y muestra accesos rápidos al expediente.

### Alertas de vacunación
Muestra hasta 6 dosis con `proxima_dosis` dentro de los próximos 30 días o vencidas, incluyendo:
- Paciente.
- Vacuna y dosis.
- Fecha de próxima dosis.
- Estado calculado (`estado_dosis()`): Aplicada, Programada, Próxima dosis o Refuerzo vencido.

### Manejo de esquema incompleto
Antes de consultar tablas clínicas, usa `tabla_existe()` para evitar fallos cuando no se ha cargado completamente el esquema.

---

## 3. Gestión de pacientes

**Archivo principal:** `pacientes.php`  
**Sección de menú:** Pacientes

### 3.1 Listado de pacientes
Muestra una tabla con pacientes activos y su información principal:
- Nombre completo.
- Edad (calculada desde fecha de nacimiento).
- Sexo.
- Representante.
- Teléfono de contacto.
- Fecha de registro.
- Acciones.

### 3.2 Búsqueda, filtros y ordenamiento
Parámetros soportados por GET:
- `busqueda`: busca por primer/segundo nombre o primer/segundo apellido (LIKE).
- `orden_fecha`: `ASC` o `DESC` (por `created_at`).
- `orden_nombre`: `ASC` o `DESC` (por nombre/apellido).
- `vacunados=1`: filtra pacientes que tienen al menos un registro en `vacunas`.

Comportamiento:
- Si se elige orden por nombre, se prioriza ese orden.
- Si no, se usa orden por fecha de registro.
- El filtro "Solo vacunados" solo se aplica si existe la tabla `vacunas`.

### 3.3 Acciones por paciente
Desde la tabla se puede:
- Abrir el expediente (`ver_paciente.php?id=...`).
- Editar antecedentes (abre modal `#modalAntecedentes`).
- Editar datos del paciente (abre modal `#modalEditarPaciente`).

### 3.4 Registro de nuevo paciente
**Archivo:** `nuevo_paciente.php`

Formulario dividido en bloques:

#### A. Datos personales del paciente
- Primer nombre (obligatorio)
- Segundo nombre (opcional)
- Primer apellido (obligatorio)
- Segundo apellido (opcional)
- Fecha de nacimiento (obligatoria)
- Sexo (obligatorio)
- Lugar de nacimiento (opcional)

#### B. Datos del representante
- Nombre y apellido (obligatorios)
- Cédula (obligatoria)
- Parentesco (Madre/Padre/Tutor legal/Otro)
- Teléfono (obligatorio)
- Dirección (opcional)

#### C. Antecedentes médicos iniciales
- Grupo sanguíneo.
- Alertas/datos críticos de emergencia (checkboxes).
- Condiciones médicas comunes (checkboxes).
- Otros antecedentes personalizados (campos dinámicos).

**Prellenado inteligente:**
Si se llega desde el selector de paciente con `?nombre=...`, el sistema intenta separar el nombre en partes para prellenar nombre/apellido.

**Procesamiento (`procedures/registrarPaciente.php`):**
- Valida datos obligatorios y fecha válida/no futura.
- Normaliza sexo.
- Busca representante por cédula:
  - si existe, lo reutiliza y actualiza sus datos;
  - si no existe, lo crea.
- Inserta el paciente (activo = 1).
- Guarda antecedentes en tablas relacionales.
- Usa transacción (`begin_transaction` / `commit` / `rollback`).
- Redirige al expediente recién creado en caso de éxito.

### 3.5 Edición de paciente
**Modal:** `templates/modal_editar_paciente.php`  
**Action:** `procedures/actualizarPaciente.php`

Permite editar:
- Nombres y apellidos.
- Fecha de nacimiento.
- Sexo.
- Lugar de nacimiento.
- Estado (Activo/Inactivo).
- Datos del representante (nombre, apellido, cédula, parentesco, teléfono, dirección).

**Reglas destacadas:**
- Valida campos obligatorios y fecha no futura.
- Carga el paciente actual y su `representante_id`.
- Si ya tiene representante, lo actualiza; si no, crea uno y lo vincula.
- Actualiza el paciente en transacción.
- Redirige al origen (`pacientes` o `expediente`).

---

## 4. Expediente del paciente

**Archivo:** `ver_paciente.php`  
**Sección de menú:** Pacientes

### 4.1 Carga del expediente
Recibe el parámetro `id` (ID del paciente). Si existe, carga:
- Datos del paciente.
- Datos del representante.
- Consultas (si existe la tabla `consultas`).
- Vacunas (si existe la tabla `vacunas`).
- Antecedentes en formato JSON para edición/renderizado.

### 4.2 Información mostrada
- Nombre completo e iniciales.
- Edad, sexo, fecha de nacimiento y lugar de nacimiento.
- Resumen de representante y contacto.
- Próxima dosis de vacuna (si hay).
- Alertas y antecedentes (render visual con badges/listas).
- Historial de consultas.
- Historial de vacunación.

### 4.3 Acciones disponibles en el expediente
- Volver al listado de pacientes.
- Imprimir/descargar expediente (abre `descargar_expediente.php`).
- Editar datos del paciente (modal).
- Gestionar antecedentes (modal).
- Registrar nueva consulta (modal).
- Editar consulta (modal por fila).
- Registrar dosis de vacuna (modal).
- Editar dosis de vacuna (modal por fila).

### 4.4 Consultas en expediente
La sección de consultas muestra tabla con:
- Fecha.
- Médico (pediatra que registró).
- Motivo.
- Diagnóstico.
- Tratamiento.
- Botón de edición.

Si no hay consultas, muestra estado vacío.

### 4.5 Vacunas en expediente
La sección de vacunas muestra:
- Vacuna.
- Dosis.
- Fecha de aplicación.
- Lote.
- Próxima dosis.
- Estado (badge calculado).
- Botón de edición.

También incluye un acceso al módulo general de vacunación.

---

## 5. Antecedentes médicos

Este módulo está distribuido entre utilidades, modal y procedimientos.

### 5.1 Estructura de antecedentes
Los antecedentes se manejan como una estructura lógica con cuatro bloques:
- `emergencia`: antecedentes críticos/marcados como alerta.
- `condiciones`: condiciones comunes.
- `grupo_sanguineo`: tipo de sangre / Rh.
- `otros`: antecedentes personalizados escritos por el usuario.

### 5.2 Fuentes de datos
- **Catálogo base:** tabla `cat_antecedentes`.
- **Asignación por paciente:** tabla `paciente_antecedentes`.

Funciones de `procedures/utilidades.php` cargan listas desde BD y, si falla la consulta, usan listas predeterminadas.

### 5.3 Modal de antecedentes (`templates/modal_antecedentes.php`)
Permite:
- Seleccionar grupo sanguíneo.
- Marcar/desmarcar alertas críticas.
- Marcar/desmarcar condiciones comunes.
- Agregar/eliminar campos dinámicos para "otros antecedentes".

El modal se abre desde botones con clase `.btn-abrir-antecedentes` y usa atributos `data-*` (`id`, `nombre`, `redirect`, `antecedentes`).

### 5.4 Guardado de antecedentes (`procedures/actualizarAntecedentes.php`)
- Valida método POST y paciente existente.
- Recibe arrays de emergencia/condiciones/otros y grupo sanguíneo.
- Ejecuta `guardar_antecedentes_paciente()` dentro de transacción.
- Guarda mensaje de éxito/error en sesión.
- Redirige a la página de origen.

### 5.5 Lógica de persistencia (`guardar_antecedentes_paciente()`)
- Elimina antecedentes previos del paciente (`DELETE FROM paciente_antecedentes`).
- Crea en catálogo (`cat_antecedentes`) los antecedentes que no existan.
- Inserta nuevamente las relaciones del paciente.
- Guarda grupo sanguíneo como antecedente con nombre `Grupo Sanguíneo: ...`.
- Guarda "otros antecedentes" marcándolos con la observación `Otro antecedente`.

### 5.6 Visualización
- `renderizar_antecedentes_html()`: renderiza bloques visuales (alertas críticas, condiciones, otros).
- `resumen_antecedentes_texto()`: genera resumen compacto para tablas/badges.
- `json_antecedentes_paciente()`: empaqueta antecedentes para precargar el modal.

---

## 6. Historiales clínicos / Consultas

**Archivo principal:** `historiales.php`  
**Sección de menú:** Historiales clínicos

### 6.1 Listado global de consultas
Muestra consultas registradas (hasta 200) con:
- Fecha y hora.
- Paciente.
- Médico.
- Motivo.
- Diagnóstico.
- Tratamiento.
- Acciones (abrir expediente, editar consulta).

### 6.2 Métricas del módulo
- Total de consultas.
- Pacientes atendidos (distintos).
- Consultas del mes actual.

### 6.3 Búsqueda
El parámetro `busqueda` filtra por:
- Nombre/apellido del paciente.
- Motivo de consulta.
- Diagnóstico.

### 6.4 Registro de consulta
Se puede registrar desde:
- El modal en `historiales.php`.
- El modal en `ver_paciente.php`.

**Action:** `procedures/guardarConsulta.php`

Campos:
- Paciente (selector con búsqueda).
- Fecha y hora (`datetime-local`).
- Motivo de consulta (obligatorio).
- Peso (kg), talla (cm), circunferencia cefálica (cm) (opcionales en formulario).
- Examen físico.
- Diagnóstico.
- Indicaciones / tratamiento.

**Validaciones y reglas:**
- Requiere paciente válido y motivo.
- Requiere sesión de pediatra (`id_pediatra`) para registrar.
- Verifica que la tabla `consultas` exista.
- Verifica que el paciente exista y esté activo.
- Convierte fecha a formato SQL.
- Si peso/talla vienen vacíos, guarda `0.0` (porque son NOT NULL en BD).
- Circunferencia vacía se guarda como `NULL`.
- Redirige al origen (`historiales` o expediente, ancla `#consultas`).

### 6.5 Edición de consulta
**Modal:** `templates/modal_editar_consulta.php`  
**Action:** `procedures/actualizarConsulta.php`

- Permite modificar fecha, motivo, antropometría, examen físico, diagnóstico y tratamiento.
- Requiere sesión de pediatra.
- Valida consulta válida y motivo.
- Actualiza la consulta por `id_consulta`.
- Redirige al origen.

---

## 7. Vacunación

**Archivo principal:** `vacunacion.php`  
**Sección de menú:** Registros de Vacunación

### 7.1 Listado y seguimiento de dosis
Muestra registros de vacunas (hasta 200) con:
- Paciente.
- Vacuna.
- Dosis.
- Fecha de aplicación.
- Próxima dosis.
- Lote.
- Estado.
- Acciones (ver expediente, editar dosis).

### 7.2 Métricas
- Dosis registradas.
- Pacientes vacunados (distintos).
- Dosis por revisar (próximas 30 días o vencidas).
- Dosis vencidas.

### 7.3 Filtros disponibles
La vista soporta filtros combinados por GET:
- `busqueda` (nombre del paciente o nombre de vacuna)
- `paciente` (ID)
- `vacuna` (nombre exacto)
- `dosis` (texto exacto)
- `estado`:
  - `por_revisar` (próxima dosis <= hoy + 30 días)
  - `proximas` (entre hoy y hoy + 30 días)
  - `vencidas` (próxima dosis < hoy)
  - `aplicada` (sin próxima dosis)

### 7.4 Estados de vacunación
La función `estado_dosis()` define:
- **Aplicada**: no hay `proxima_dosis`.
- **Refuerzo vencido**: `proxima_dosis` ya pasó.
- **Próxima dosis**: vence en 30 días o menos.
- **Programada**: fecha futura mayor a 30 días.

### 7.5 Registro de dosis
Se puede registrar desde:
- Modal en `vacunacion.php`.
- Modal en `ver_paciente.php`.

**Action:** `procedures/guardarVacuna.php`

Campos:
- Paciente.
- Vacuna (selector con sugerencias del esquema).
- Dosis.
- Fecha de aplicación.
- Próxima dosis (opcional).
- Lote (opcional).
- Observaciones (opcional).

**Reglas:**
- Valida paciente, vacuna, dosis y fecha de aplicación.
- Verifica existencia de tabla `vacunas`.
- Verifica que el paciente exista y esté activo.
- Guarda `id_pediatra` de la sesión si está disponible.
- Convierte fechas al formato SQL.
- Redirige al origen (`vacunacion` o expediente, ancla `#vacunas`).

### 7.6 Edición de dosis
**Modal:** `templates/modal_editar_vacuna.php`  
**Action:** `procedures/actualizarVacuna.php`

Permite modificar vacuna, dosis, fechas, lote y observaciones.

### 7.7 Esquema de vacunación recomendado
La página muestra una tarjeta con el esquema recomendado (catálogo).
- Se obtiene con `obtener_esquema_vacunacion()`.
- Si la tabla `esquema_vacunacion` no existe, la función intenta crearla y sembrar datos predeterminados.
- Si no puede consultar la BD, retorna una lista predeterminada en memoria.

### 7.8 Agregar vacuna al esquema
**Modal en `vacunacion.php`**  
**Action:** `procedures/guardarEsquemaVacuna.php`

Campos:
- Nombre de la vacuna.
- Edad recomendada.
- Descripción.

Reglas:
- Requiere sesión iniciada.
- Valida campos obligatorios.
- Evita duplicados por nombre (comparación case-insensitive).
- Inserta en `esquema_vacunacion`.

---

## 8. Configuración de cuenta

**Archivo:** `configuracion.php`  
**Action:** `procedures/actualizarPerfil.php`  
**Sección de menú:** Configuración

### 8.1 Perfil profesional
Permite actualizar:
- Nombres
- Apellidos
- Colegio médico
- Correo electrónico
- Teléfono

Campos no editables en la UI:
- Cédula
- Nro. MPPS

**Validaciones (`accion=perfil`):**
- Requiere sesión activa.
- Nombre, apellido y email válido obligatorios.
- Verifica que el email no esté en uso por otro pediatra.
- Actualiza sesión (`$_SESSION['nombre']`) al guardar.

### 8.2 Cambio de contraseña
Formulario de seguridad (`accion=password`):
- Contraseña actual
- Nueva contraseña
- Confirmación

**Validaciones:**
- La contraseña actual debe coincidir.
- La nueva contraseña debe tener al menos 6 caracteres.
- La confirmación debe coincidir.
- Guarda la nueva contraseña hasheada.

### 8.3 Acceso sin sesión
Si no hay pediatra autenticado, la página muestra un aviso y un botón para ir al login.

---

## 9. Ayuda

**Archivo:** `ayuda.php`  
**Sección de menú:** ¿Cómo usar el sistema?

Módulo informativo/guía para usuarios. Incluye:
- Introducción a MediPortal.
- Primeros pasos (registro, inicio de sesión, registro de pacientes, documentación de atención).
- Tarjetas explicativas de los módulos principales:
  - Inicio / Dashboard
  - Pacientes
  - Historiales clínicos
  - Vacunación
  - Configuración
- Consejos rápidos de uso.

No ejecuta operaciones de negocio sobre la base de datos; su función es orientar el uso del sistema.

---

## 10. Descarga/impresión de expediente

**Archivo:** `descargar_expediente.php`

### Función
Genera una vista tipo documento clínico imprimible del expediente del paciente.

### Datos incluidos
- Datos del paciente (nombre, edad, fecha de nacimiento, sexo, lugar de nacimiento, fecha de registro).
- Datos del representante (nombre, parentesco, cédula, teléfono, dirección).
- Antecedentes médicos (grupo sanguíneo, alertas, condiciones, otros).
- Historial de consultas.
- Historial de vacunación.

### Comportamiento
- Recibe `id` del paciente por GET.
- Carga datos desde BD (paciente, representante, consultas y vacunas).
- Si se abre con `download=1`, ejecuta descarga automática de PDF en el navegador usando `html2pdf.js`.
- También incluye botón manual "Descargar PDF".

### Nombre de archivo
El PDF se genera con nombre basado en el paciente, por ejemplo:
```text
Expediente_Nombre_Apellido.pdf
```

---

## Componentes reutilizables

### `templates/header.php`
- Define el `<head>` HTML común.
- Carga fuentes, Bootstrap, Bootstrap Icons y hojas CSS del proyecto.
- Usa versionado por `filemtime()` para CSS (cache-busting).

### `templates/sidebar.php`
- Barra lateral de navegación (desktop) y menú móvil.
- Resalta la sección activa usando `$seccion_activa`.
- Incluye accesos a: Inicio, Pacientes, Historiales clínicos, Registros de Vacunación, Ayuda, Configuración y Cerrar sesión.
- Script JS incorporado para:
  - colapsar/expandir sidebar en escritorio;
  - recordar estado en `localStorage` (`mediportal_sidebar_colapsado`);
  - abrir/cerrar menú móvil;
  - cerrar menú móvil con clic en backdrop o tecla `Escape`.

### `templates/busqueda_superior.php`
Componente de búsqueda con:
- Input de búsqueda.
- Botón de limpiar.
- Sugerencias en vivo (coincidencias por texto/subtítulo).
- Soporte de teclado (flechas, Enter, Escape).
- Envío de formulario o navegación directa a URL de sugerencia.

### `templates/selector_paciente.php`
Selector reutilizable para formularios de consulta/vacuna:
- Busca pacientes por nombre en una lista local precargada.
- Guarda el ID real en un input hidden (`name="id_paciente"` por defecto).
- Permite limpiar selección.
- Valida al enviar:
  - si el texto coincide exactamente con un paciente, lo asigna;
  - si no hay coincidencia, muestra alerta y ofrece ir a registrar un nuevo paciente (con nombre prellenado).

### `templates/selector_vacuna.php`
Selector reutilizable para nombre de vacuna:
- Sugiere vacunas desde `$esquema_vacunacion`.
- Permite escribir una vacuna no listada.
- Incluye opción "Otra" en sugerencias.
- Interfaz con autocompletado y limpieza.

### Modales
- `modal_antecedentes.php`: gestión de antecedentes.
- `modal_editar_paciente.php`: edición de datos personales y representante.
- `modal_editar_consulta.php`: edición de consulta clínica.
- `modal_editar_vacuna.php`: edición de dosis de vacuna.

Estos modales se reutilizan en diferentes pantallas (por ejemplo, listado y expediente).

---

## Procedimientos backend (actions)

| Archivo | Método | Función principal |
|---|---|---|
| `procedures/bddConexion.php` | - | Crea conexión `$mysqli` y configura `utf8mb4`. |
| `procedures/utilidades.php` | - | Funciones de formato, validación, antecedentes, vacunas y seguridad. |
| `procedures/buscarPediatra.php` | POST | Autentica pediatra por cédula y contraseña; inicia sesión. |
| `procedures/registroPediatra.php` | POST | Registra pediatra (con hash de contraseña y validación de duplicados). |
| `procedures/cerrarSesion.php` | GET | Cierra sesión y redirige al login. |
| `procedures/registrarPaciente.php` | POST | Crea/actualiza representante, crea paciente y guarda antecedentes iniciales. |
| `procedures/actualizarPaciente.php` | POST | Actualiza datos del paciente y su representante. |
| `procedures/actualizarAntecedentes.php` | POST | Reemplaza antecedentes del paciente por los recibidos del modal. |
| `procedures/guardarConsulta.php` | POST | Registra una consulta médica asociada a paciente y pediatra en sesión. |
| `procedures/actualizarConsulta.php` | POST | Actualiza una consulta existente. |
| `procedures/guardarVacuna.php` | POST | Registra una dosis de vacuna para un paciente. |
| `procedures/actualizarVacuna.php` | POST | Actualiza una dosis de vacuna existente. |
| `procedures/guardarEsquemaVacuna.php` | POST | Agrega una vacuna al catálogo `esquema_vacunacion`. |
| `procedures/actualizarPerfil.php` | POST | Actualiza perfil profesional o cambia contraseña según `accion`. |

---

## Utilidades compartidas

Archivo: `procedures/utilidades.php`

### Identidad y formato
- `nombre_paciente()` / `iniciales_paciente()`
- `nombre_pediatra()`
- `calcular_edad()`
- `formatear_fecha()`
- `etiqueta_sexo()` / `normalizar_sexo()`
- `resumen_texto()`

### Base de datos y UI
- `tabla_existe()` (verifica existencia de tablas en el esquema actual)
- `estado_dosis()` (calcula estado/estilo de vacunas)
- `mostrar_alerta_swal()` (imprime SweetAlert desde sesión)

### Antecedentes
- `lista_datos_emergencia()`
- `lista_condiciones_comunes()`
- `lista_grupos_sanguineos()`
- `obtener_antecedentes_paciente()`
- `guardar_antecedentes_paciente()`
- `json_antecedentes_paciente()`
- `parsear_antecedentes()`
- `empaquetar_antecedentes()`
- `renderizar_antecedentes_html()`
- `resumen_antecedentes_texto()`

### Seguridad
- `hashear_password()`
- `verificar_password()` (soporta hash moderno y migración de texto plano heredado)

### Vacunación
- `obtener_esquema_vacunacion()` (consulta catálogo, crea/siembra tabla si falta, o retorna fallback)

---

## Comportamientos y validaciones importantes

- **Mensajes de sistema:** se usan mensajes flash en sesión (`$_SESSION['swal_message']`) para mostrar éxito/error.
- **Contraseñas:** se almacenan con hash; login soporta rehash automático de hashes antiguos o contraseñas heredadas.
- **Registro de pediatra:** evita duplicados por cédula o correo.
- **Pacientes y representantes:**
  - el representante se reutiliza por cédula al registrar paciente;
  - al editar paciente, se actualiza o crea representante según corresponda.
- **Antecedentes:** se guardan en tablas relacionales (no solo como texto plano); el sistema también puede interpretar formatos antiguos serializados/texto.
- **Consultas:**
  - requieren paciente válido;
  - el registro de consulta exige sesión de pediatra;
  - peso y talla se guardan como `0.0` si se omiten (por esquema de BD).
- **Vacunas:**
  - requieren paciente activo para registrar;
  - el estado se calcula dinámicamente según `proxima_dosis`.
- **Esquema de vacunación:** el sistema intenta autoasegurar la tabla/catálogo si no existe.
- **Navegación:** sidebar responsive con persistencia de estado colapsado en escritorio.

---

## Observaciones técnicas

- El proyecto no utiliza un framework MVC; la lógica está organizada en páginas PHP + `procedures/` + `templates/`.
- No se observan archivos de dependencias PHP (Composer) ni JS (npm) porque las librerías se consumen por CDN y el backend usa PHP nativo.
- Algunas páginas consultan datos clínicos solo si las tablas existen (`tabla_existe()`), lo que hace la interfaz más tolerante ante instalaciones incompletas.
- `configuracion.php` maneja explícitamente el caso de usuario no autenticado. Otros módulos dependen principalmente de la navegación desde login y de validaciones en acciones.
- Existe un archivo `procedures/registroPediatra - copia.php` que parece copia manual y no forma parte del flujo principal.
- El SQL incluye bloques repetidos de creación de tablas al final; se recomienda depurarlo para mantenimiento futuro.

---

## Sugerencia de uso (flujo recomendado)

1. Ejecutar `database/mediportal.sql`.
2. Configurar `procedures/bddConexion.php`.
3. Iniciar sesión o registrar un pediatra.
4. Registrar pacientes desde el módulo **Pacientes**.
5. Completar antecedentes desde el expediente o el listado.
6. Registrar consultas en **Historiales clínicos** o dentro del expediente.
7. Registrar y controlar vacunas en **Registros de Vacunación**.
8. Usar **Configuración** para mantener actualizados los datos del pediatra.
9. Descargar el expediente en PDF cuando se requiera compartir o imprimir.

---

## Licencia / uso

No se encontró un archivo de licencia en el repositorio. Si este proyecto se va a distribuir o publicar, se recomienda agregar una licencia explícita (`LICENSE`).