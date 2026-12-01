# Agenda Familiar (familyteam)

Calendario compartido de la familia: vacaciones, días de oficina en CDMX, consejo técnico, asuetos y eventos especiales.

- **Backend:** PHP 8.1+ con [Slim 4](https://www.slimframework.com/) y MySQL/MariaDB (API JSON).
- **Frontend:** una sola página (`public/index.html`), sin dependencias, con estilo Liquid Glass y adaptable a PC, tableta y celular.
- **Pensado para móvil:** la página y la API van separadas; se instala como PWA y después se puede empaquetar con Capacitor (iOS y Android).

## Estructura

```
familyteam/
├─ public/            ← lo único que se publica (index.html, index.php, manifest, íconos)
├─ src/               ← código PHP (rutas, autenticación, eventos, usuarios)
├─ database/schema.sql
├─ bin/               ← migrate.php, seed.php, create-user.php, router.php (servidor de desarrollo)
├─ .env.example       ← copia a .env y llena (nunca se sube a git)
└─ .htaccess          ← por si el hosting apunta a la carpeta del proyecto en vez de public/
```

## Instalación local (Laragon u otro)

1. Crea una base de datos vacía, por ejemplo `familyteam` (utf8mb4).
2. Copia `.env.example` a `.env` y llena `DB_*`.
3. Instala dependencias y crea las tablas:

   ```bash
   composer install
   php bin/migrate.php
   php bin/seed.php
   ```

   `seed.php` carga los asuetos de México 2026-2027 y los eventos iniciales (solo si la tabla está vacía).
4. Crea los usuarios (pregunta la contraseña en pantalla):

   ```bash
   php bin/create-user.php correo@ejemplo.com "Nombre" admin yo
   php bin/create-user.php correo2@ejemplo.com "Nombre" editor esposa
   php bin/create-user.php correo3@ejemplo.com "Nombre" viewer hijo
   ```

   Roles: `admin` (todo, incluye usuarios), `editor` (agrega, edita y elimina eventos), `viewer` (solo lectura).
   Persona: `yo`, `esposa`, `hijo` o `hija`.
5. Abre el sitio. En Laragon: `http://familyteam.test` (Menú → Apache → Reload). Sin Laragon:

   ```bash
   php -S 127.0.0.1:8080 -t public bin/router.php
   ```

## API (resumen)

Todas las rutas van bajo `/api` y devuelven JSON. Salvo `POST /login`, requieren `Authorization: Bearer <token>`.

| Método y ruta | Qué hace |
|---|---|
| `POST /login` | `{email, password}` → `{token, user}` (máximo 8 intentos fallidos cada 15 min) |
| `POST /logout` | Cierra la sesión |
| `GET /state` | Usuario, nombres de la familia y todos los eventos (la página lo consulta cada ~30 s) |
| `POST/PUT/DELETE /events[/id]` | Gestionar eventos (editor o admin) |
| `PUT /people` | Cambiar los nombres de la familia (editor o admin) |
| `POST /password` | Cambiar la propia contraseña |
| `GET/POST/PUT/DELETE /users[/id]` | Gestionar usuarios (solo admin) |

## Despliegue en un hosting

- **Recomendado:** un subdominio propio (por ejemplo `familyteam.tudominio.com`) con la raíz apuntando a `public/`.
  Queda aislado de cualquier otro sitio (cookies, `.htaccess`) y la PWA/app móvil se configuran sin trucos.
- **Alternativa (subcarpeta o raíz = proyecto):** el `.htaccess` de la raíz redirige todo a `public/` y deja inaccesibles `.env`, `src/` y `vendor/`. La ruta base se detecta sola; si falla, define `BASE_PATH` en `.env`.
- Sube el código (git), crea `.env` **en el servidor**, y ejecuta `composer install --no-dev --optimize-autoloader` y `php bin/migrate.php`.
- Usa HTTPS siempre. Si el hosting usa OPcache, reinícialo después de desplegar.

## Seguridad

- Las contraseñas se guardan con `password_hash` (bcrypt); las sesiones son tokens aleatorios guardados con hash SHA-256 y caducan a los 90 días (`TOKEN_DAYS`).
- No subas `.env` ni claves a git (ya está en `.gitignore`).
- `CORS_ORIGINS` queda vacío (solo mismo origen). Agrega ahí los orígenes de la app móvil cuando exista.

## Siguientes pasos previstos

1. PWA completa (modo sin conexión con service worker).
2. Empaquetar con Capacitor para iOS y Android.
3. Recordatorios con notificaciones.
4. Pantalla de administración de usuarios (por ahora: `bin/create-user.php` o la API).
