# Agenda Familiar (familyteam)

Antes de trabajar, lee `docs/CONTINUAR.md`: describe el proyecto, su estado, cómo correrlo en el equipo del usuario, lo pendiente y las reglas de trabajo.

Resumen rápido:
- Slim 4 + MySQL en `src/` y `public/index.php`; página de un solo archivo en `public/index.html`.
- Todo en español (México). Rama de trabajo: `claude/exciting-bardeen-r9rkep`; `git pull` antes de empezar.
- Nunca subir `.env`, claves ni datos de producción. No desplegar sin aprobación expresa del usuario.
- El puerto 8080 de ese equipo está ocupado; usar el 8099 para `php -S 127.0.0.1:8099 -t public bin/router.php`.
