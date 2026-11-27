# Esquema inicial

Las migraciones iniciales cubren los destinos Bitel permitidos, configuración, tipos y solicitudes de reportes y metadatos mínimos de auditoría de solicitudes. Los cuerpos de respuestas Bitel y credenciales no se guardan en `bitel_request_logs`. Las tablas Laravel de usuarios, sesiones y colas las crea el framework.

La matriz completa solicitada (roles y permisos granulares, distribuidores, scopes CP/DF, WhatsApp, sesiones, resultados/archivos, agentes, eventos y auditoría administrativa) aún no está implementada en este esqueleto.

Base de datos de destino: MariaDB/MySQL. Crear una base y usuario dedicados; definir `DB_*` en el entorno del servidor. No ejecutar migraciones sobre producción sin respaldo y revisión del administrador.
