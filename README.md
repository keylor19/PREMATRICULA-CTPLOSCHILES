# Sistema de Prematrícula y Matrícula — CTP Los Chiles

Sistema web para gestionar la prematrícula y matrícula del Colegio Técnico Profesional de Los Chiles. Permite a los docentes registrar estudiantes por período, y al administrador configurar niveles, secciones, talleres, carreras técnicas y períodos, además de revisar y exportar las solicitudes recibidas.

Construido con [Laravel](https://laravel.com) 13, Blade + Tailwind CSS, y MySQL.

## Modalidades soportadas

- **Diurna**: estudiantes de sétimo a undécimo, organizados por sección y taller (grupos A/B).
- **Nocturna**: carreras técnicas nocturnas, con manejo especial para estudiantes mayores de edad (son su propio encargado).
- **Plan Nacional**: educación especial, con campos propios (adecuación, boleta de ubicación, nivel de funcionamiento, técnicas).

## Roles

- **Docente**: matricula estudiantes en las modalidades que tenga asignadas, ve y gestiona únicamente sus propias matrículas (descarga de PDF, reenvío de correo), y puede **ratificar** de un período a otro a los estudiantes que ya matriculó antes, reutilizando sus datos y solo actualizando la sección/especialidad del nuevo año.
- **Administrador**: gestiona docentes, períodos, modalidades, niveles/secciones/talleres/carreras y su capacidad, revisa y edita todas las matrículas, y exporta a Excel por período y modalidad.

- **Acceso a becas** (permiso, no rol): el administrador lo activa por usuario en `/admin/docentes`. Quien lo tiene entra por el botón "Formularios de Beca" de la página de inicio, busca a cualquier estudiante matriculado en el período activo por su cédula y llena el formulario TE-01 de Transporte o el de Comedor. Los datos que ya están en la matrícula se cargan solos; solo se piden los propios del formulario y los del encargado que la matrícula no pregunta (género, nacionalidad, fecha de nacimiento). Hay una sola solicitud por estudiante, tipo de beca y período, y se descarga en PDF para firmar y sellar. Los administradores tienen este acceso siempre.

El registro público está deshabilitado a propósito: las cuentas de docente y administrador las crea el administrador desde el panel interno (`/admin/docentes`).

## Requisitos

- PHP 8.3.36+, 8.4.27+ o 8.5.12+ con las extensiones habituales de Laravel (mbstring, pdo_mysql, fileinfo, gd/imagick para PDF). Las versiones anteriores de cada rama son vulnerables a PHP2Shell (CVE-2026-109618 / CVE-2026-109619, RCE sin autenticación) y `composer install` las rechaza. En el `php.ini` del servidor conviene además `session.upload_progress.enabled = Off` (mitiga CVE-2026-115560, aún sin parche).
- Composer
- Node.js 18+ y npm
- MySQL 8

## Instalación

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate
```

Editá `.env` con los datos reales de tu base de datos y del correo SMTP institucional (ver más abajo). Luego:

```bash
php artisan migrate
php artisan db:seed   # crea el usuario admin inicial y las 3 modalidades (Diurna, Nocturna, Plan Nacional)
npm run build          # o `npm run dev` en desarrollo
php artisan serve
```

El seeder de admin crea `admin@ctp.local`. Si definiste `ADMIN_INITIAL_PASSWORD` en tu `.env` antes de sembrar, esa es su contraseña; si no, usa una genérica y te avisa en pantalla que la cambiés apenas entres. Después necesitás crear al menos un período de matrícula activo (`/admin/periodos`) y configurar niveles/secciones/talleres o carreras (`/admin/configuracion`) antes de que los docentes puedan matricular.

Este `admin@ctp.local` arranca como admin normal. Para que además pueda borrar períodos de matrícula, promovelo a superadmin. Borrar un período es irreversible y elimina **todas** sus matrículas, documentos y solicitudes de beca. Por eso el período tiene que estar cerrado y hay que escribir su nombre exacto para confirmar. Los estudiantes y encargados que también estén en otro período se conservan.

```bash
php artisan app:hacer-super-admin admin@ctp.local
```

## Envío de correos (cola)

El correo de confirmación de cada matrícula no se envía mientras el docente espera: queda en la tabla `jobs` y lo manda un proceso aparte. **Sin ese proceso corriendo, los correos no salen.** Si un envío falla se reintenta dos veces (al minuto y a los 5 minutos); si sigue fallando queda en `failed_jobs` y en el log con el código de la matrícula.

En el servidor (Linux) dejalo corriendo con Supervisor, por ejemplo en `/etc/supervisor/conf.d/prematricula-cola.conf`:

```ini
[program:prematricula-cola]
command=php /ruta/al/proyecto/artisan queue:work --rest=2 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
stdout_logfile=/ruta/al/proyecto/storage/logs/cola.log
```

`--rest=2` deja 2 segundos entre correos para no pasar el límite de unos 30 por minuto de Office 365. Después de cada despliegue corré `php artisan queue:restart` para que el proceso tome el código nuevo. Si un correo quedó en `failed_jobs`, `php artisan queue:retry all` lo vuelve a intentar (o el docente puede usar "Reenviar correo").

En desarrollo, con `MAIL_MAILER=log`, podés correr `php artisan queue:work` en otra terminal, o poner `QUEUE_CONNECTION=sync` en `.env` para que se envíe al instante.

## Variables de entorno relevantes

- `DB_*`: conexión MySQL.
- `MAIL_*`: SMTP para el envío automático del correo de confirmación de cada matrícula (con el PDF de la boleta adjunto). En desarrollo/pruebas usá `MAIL_MAILER=log` para no enviar correos reales.
- `APP_DEBUG`: **debe quedar en `false` en producción** — con `true` expone trazas de error y detalles internos.
- `SESSION_SECURE_COOKIE`: poné `true` si el sitio corre bajo HTTPS (recomendado en producción).
- `ADMIN_INITIAL_PASSWORD`: contraseña real que usa `AdminUserSeeder` para `admin@ctp.local` al sembrar. Se define solo en tu `.env` local/del servidor — **nunca se escribe en el código ni se sube al repo** (el repo es público). Si la dejás sin definir, el seeder usa una contraseña genérica que hay que cambiar manualmente después.

## Pruebas

```bash
php artisan test
```

Cubre autenticación, control de acceso por rol (docente vs. administrador), que un docente no pueda ver ni descargar matrículas de otro (protección contra IDOR), el manejo de cupos bajo concurrencia (bloqueo a nivel de fila para evitar sobrecupo cuando dos docentes matriculan al mismo tiempo en el último cupo disponible), y el flujo de ratificación entre períodos.

## Estructura relevante

- `app/Http/Controllers/PrematriculaController.php` — flujo del docente: crear, listar, descargar PDF, reenviar correo y ratificar matrículas.
- `app/Http/Controllers/Admin/` — panel de administración (dashboard, matrículas, configuración de niveles/secciones/talleres/carreras, períodos, modalidades, docentes).
- `app/Services/BoletaPdfBuilder.php` — genera la boleta en PDF y le adjunta los documentos digitales entregados.
- `app/Exports/` — exportación a Excel de las matrículas por período/modalidad.

## Seguridad

Antes de publicar o desplegar en producción, verificá que:

- `.env` nunca se suba al repositorio (ya está en `.gitignore`).
- El `.env` del servidor parte de `.env.production.example`, que ya trae `APP_ENV=production`, `APP_DEBUG=false`, sesiones cifradas, cookies solo por HTTPS y `LOG_LEVEL=warning`. Como red de seguridad, si la app corre en `production` con `APP_DEBUG=true`, lo apaga sola y deja un aviso en el log.
- La contraseña de la cuenta de correo SMTP y la de la base de datos sean credenciales dedicadas, no reutilizadas.
- Corrés `composer audit` periódicamente para detectar dependencias con vulnerabilidades conocidas.
Protecciones de integridad que conviene conocer:

- **Nadie se autoelimina la cuenta**: borrar un usuario arrastraría en cascada sus matrículas. Cuando el admin elimina a un docente desde `/admin/docentes`, sus matrículas pasan primero a nombre de ese admin.
- **Borrar una matrícula** (admin) solo elimina al estudiante y a sus encargados si ninguna otra matrícula (de otro período) los usa.
- El servidor valida que la modalidad esté asignada al docente y que nivel, sección, carrera y opciones pertenezcan a esa modalidad y estén activos; no se confía en lo que filtra el formulario.
- Los Excel exportados guardan como texto cualquier valor que empiece con `=` (evita inyección de fórmulas), y DomPDF no puede cargar recursos remotos ni leer archivos fuera de `public/` y `storage/fonts`.
