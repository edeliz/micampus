# Continuar el proyecto Agenda Familiar (familyteam)

Guía para retomar el trabajo en una conversación nueva (por ejemplo, Claude Code abierto en `D:\laragon\www\familyteam`).
Léela completa antes de cambiar nada.

## 1. Qué es

Calendario compartido para una familia mexicana de cuatro personas: vacaciones, días de oficina en CDMX, consejo técnico escolar, asuetos oficiales y eventos especiales. Interfaz en español (México).

- **Personas** (ids fijos): `yo` (papá), `esposa`, `hijo` (prepa), `hija` (primaria). Los nombres visibles se pueden cambiar desde la página ("Editar nombres").
- **Tipos de evento** (ids): `vacation` Vacaciones, `office` Oficina CDMX, `special` Evento especial, `consejo` Consejo Técnico (días sin clases), `holiday` Asueto oficial.
- **Color = persona** (rayas de colores cuando el evento es de varias). **Forma = tipo**: ● vacaciones, ■ oficina, ◆ especial, ▲ consejo técnico, ★ asueto.

## 2. Dónde está el código

- Repositorio: `edeliz/micampus` (GitHub), rama de trabajo `claude/exciting-bardeen-r9rkep`. El proyecto vive en la carpeta `familyteam/`; el resto del repositorio es otra app y no se toca.
- Copia local del usuario: `D:\laragon\www\familyteam` (Laragon, Apache, PHP 8.3, MySQL `root` sin contraseña).
- Antes de trabajar: `git pull` de esa rama. Al terminar: commit y push a la misma rama. No abrir pull request sin que el usuario lo pida.

## 3. Pila técnica

- **Backend:** PHP 8.1+ con Slim 4 y MySQL/MariaDB. API JSON en `/api/*`. Código en `src/`, front controller en `public/index.php`.
- **Frontend:** un solo archivo, `public/index.html`, sin dependencias ni compilación (HTML + CSS + JS plano). Fuentes de Google Fonts (Bricolage Grotesque y Figtree).
- **Base de datos:** `database/schema.sql`. Tablas: `users`, `tokens`, `login_attempts`, `events`, `settings`.
- **Autenticación:** cuentas individuales; token aleatorio (se guarda su SHA-256) enviado como `Authorization: Bearer`. Roles: `admin` (todo, incluye usuarios), `editor` (eventos y nombres), `viewer` (solo lectura). Bloqueo tras 8 intentos fallidos en 15 minutos.
- **Actualización:** la página consulta `GET /api/state` cada 30 s y al volver a la pestaña.
- Detalle de rutas y despliegue: `README.md`.

### Formato de un evento (API y página)

```json
{ "id": 7, "title": "Oficina", "type": "office", "people": ["yo"],
  "start": "2026-12-14", "end": "2027-01-29",
  "time": "08:30", "endTime": "17:00",
  "weekdays": [1, 3], "until": "2027-01-29", "note": "CDMX" }
```

`weekdays` (0 = domingo … 6 = sábado) y `until` solo existen en eventos que se repiten cada semana. `time` y `endTime` son opcionales.

## 4. Cómo correrlo en el equipo del usuario

```bash
cd D:\laragon\www\familyteam
composer install
php bin/migrate.php        # crea tablas
php bin/seed.php           # eventos iniciales (solo si la tabla está vacía)
php bin/create-user.php correo@ejemplo.com "Nombre" admin yo   # pide la contraseña
php -S 127.0.0.1:8099 -t public bin/router.php                 # servidor de desarrollo
```

Abrir `http://127.0.0.1:8099`.

**Particularidades de ese equipo (importante):**
- El **puerto 8080 está ocupado por otro programa** (no es de este proyecto). Usar 8099 u otro libre.
- El host virtual `familyteam.test` todavía no abre. Sin resolver: revisar Laragon (Preferencias → Auto virtual hosts, ejecutar como administrador, línea `127.0.0.1 familyteam.test` en `C:\Windows\System32\drivers\etc\hosts`, Apache → Reload). Alternativa: `http://localhost/familyteam/` (el `.htaccess` de la raíz redirige a `public/`).
- En Windows la contraseña se ve mientras se escribe en `create-user.php`.
- `.env` está en `.gitignore`; nunca subirlo.

## 5. Estado actual

Hecho y probado (en un entorno de pruebas Linux con MariaDB y en el Laragon del usuario):
- API completa (login, estado, eventos, nombres, contraseña, usuarios) con permisos por rol.
- Página con vistas Año, Mes, Personas (semana y mes) y Lista; franja "Próximos 14 días"; resumen por persona y "Todos libres, entre semana".
- Formulario propio: selector de tipo en tarjetas, interruptores (switch) para personas y repetición, mini calendario para fechas, selector de hora con atajos, repetición semanal.
- Estilo Liquid Glass (vidrio solo en barra, selector de vistas, tarjetas de resumen, formulario y botón flotante; el calendario va sólido para leerse bien), animaciones y adaptación a PC, tableta y celular (en celular: pestañas flotantes abajo, botón +, formulario como hoja inferior). Indicador que se desliza en los selectores.
- PWA básica: `manifest.webmanifest` e íconos (todavía sin service worker).

Datos: `seed.php` carga los asuetos de México (dic 2026 – dic 2027), Nochebuena y Fin de año como asueto, Día de Reyes, descansos de la esposa (8, 23 y 24 de dic 2026) y el evento navideño de inglés de la hija (8 de dic 2026, 9:00 am).

## 6. Pendiente

1. **Datos reales**: vacaciones escolares, días de oficina (repetición semanal) y consejos técnicos. Vacaciones de la esposa del 4 al 15 de enero de 2027: se pidieron; confirmar que existan en la base local (si no, agregarlas desde la página con "+ Agregar").
2. **Host virtual** `familyteam.test` en Laragon.
3. **Pantalla de administración de usuarios** (hoy: `bin/create-user.php` o la API).
4. **Animaciones**: que el día seleccionado se deslice en Mes y Personas; transición al cambiar de mes o semana; aparecer y desaparecer eventos con suavidad.
5. **PWA completa** (service worker, modo sin conexión) y luego **Capacitor** para iOS y Android. La API ya admite CORS configurable con `CORS_ORIGINS`.
6. **Recordatorios** con notificaciones.
7. **Despliegue a hosting** (ver sección 8). Solo cuando el usuario lo apruebe.

## 7. Reglas de trabajo

- **Idioma:** textos de la interfaz y respuestas al usuario en español de México.
- **Estilo visual:** conservar el sistema de diseño de `public/index.html` (tokens de color en `:root`, colores por persona `--p-*`, modo claro y oscuro, vidrio medido). Sin emojis como adornos. Respetar `prefers-reduced-motion`, contraste y zonas táctiles de al menos 44 px.
- **Sin dependencias nuevas** en el frontend salvo necesidad clara. Backend: mantener Slim y PDO, sin ORM.
- **Seguridad:** valores del usuario siempre escapados (`esc()` en JS, consultas preparadas en PHP). No registrar contraseñas ni tokens.
- **Datos reales del usuario**: no borrar ni reiniciar la base local (`seed.php` solo carga si está vacía). Pedir confirmación antes de cualquier operación destructiva.
- **Probar antes de dar por hecho**: si no se puede abrir la página en un navegador, decirlo con claridad en lugar de afirmar que funciona.

## 8. Producción (no tocar sin aprobación)

- Hosting previsto: sitio del usuario `coursecraft.fyi`. Recomendación acordada: subdominio `familyteam.coursecraft.fyi` con la raíz en `public/`; alternativa, la subcarpeta `/familyteam` con el `.htaccess` de la raíz.
- Los **accesos al servidor y los comandos de despliegue están en la memoria local del usuario**, en `C:\Users\liedg\.claude\projects\D--laragon-www-course-creator\memory\server_access_production.md`. **No** leer, copiar ni mostrar esos secretos en chats, commits ni archivos del repositorio, y **no desplegar** hasta que el usuario lo pida expresamente.
- Pasos generales: subir código, crear `.env` en el servidor, `composer install --no-dev --optimize-autoloader`, `php bin/migrate.php`, crear usuarios, reiniciar OPcache, usar HTTPS.

## 9. Prototipo anterior (solo referencia)

Antes de este proyecto existió una versión como artefacto en claude.ai (`https://claude.ai/artifact/3hexS234Bhhx6sN2dHBXQS`) con su propia base de datos. Ya no es la fuente de verdad: los datos oficiales son los de MySQL del proyecto.

## 10. Mensaje sugerido para iniciar la conversación nueva

```
Lee docs/CONTINUAR.md y CLAUDE.md de este proyecto (D:\laragon\www\familyteam) y continúa desde ahí.
Primero haz git pull de la rama claude/exciting-bardeen-r9rkep. No leas ni uses datos de producción.
Lo que quiero ahora: <escribe aquí la tarea>
```
