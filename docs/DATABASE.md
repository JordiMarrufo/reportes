# Esquema inicial

Las migraciones cubren destinos Bitel permitidos, configuración cifrada, tipos y solicitudes de reportes, comprobaciones de conexión, roles/permisos y scopes CP/DF. El historial de conexión almacena solo estado, códigos, latencia y metadatos filtrados; no se guardan cuerpos Bitel ni tokens. Las tablas Laravel de usuarios, sesiones y colas las crea el framework.

La matriz completa (distribuidores, scopes vinculados a reportes, WhatsApp, sesiones Bitel, resultados/archivos, agentes, eventos y auditoría administrativa) aún no está implementada.

Base de datos de destino: MariaDB/MySQL. Crear una base y usuario dedicados; definir `DB_*` en el entorno del servidor. No ejecutar migraciones sobre producción sin respaldo y revisión del administrador.

La migración `provision_initial_superadministrator_from_environment` lee `INITIAL_ADMIN_EMAIL` y `INITIAL_ADMIN_PASSWORD` solo durante su primera ejecución. El valor de contraseña debe proporcionarse fuera del repositorio. No reescribe contraseñas existentes; su rollback nunca elimina usuarios.
