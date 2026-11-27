# Integración Laravel con MSuite

Laravel solo llama al intermediario REST local. No habla con puertos internos de MSuite, no ejecuta Docker y no necesita acceso a `docker.sock`.

## Configuration

Un superadministrador puede gestionar estos valores en **Configuración → Conexión MSuite**. Se guardan en `system_settings`; los valores, incluido el token, se cifran con `APP_KEY`. El token nunca se envía de regreso a Vue. Los valores `MSUITE_*` de `.env.example` solo son valores iniciales/fallback. Mantener `MSUITE_ENABLED=false` y `BITEL_CONNECTION_MODE=mock` hasta que el administrador instale y autorice el intermediario. La URL debe usar loopback; `18080` es únicamente el puerto propuesto. No fijar la IP dinámica del contenedor.

Para habilitar el adaptador real se requiere configurar ambas opciones (`BITEL_CONNECTION_MODE=real` y `MSUITE_ENABLED=true`) junto con la URL y el token. Desplegar la configuración únicamente después de validar el puente en el entorno autorizado. La capa reporta estado del puente; solo el intermediario puede confirmar los estados privados que realmente compruebe.

Laravel aplica timeout, TLS verificable por defecto, evita redirecciones automáticas y no permite elegir URL de destino en cada solicitud. Los destinos pertenecen a la lista autorizada administrada en `bitel_systems`.

La aplicación consulta `/api/v1/health`, `/api/v1/status` y `/api/v1/test-connection`; las comprobaciones de conectividad tienen reintentos limitados. Las solicitudes de trabajo no se reintentan automáticamente para no duplicar operaciones. El Scheduler revisa cada minuto si ya venció el intervalo configurado (mínimo cinco minutos) y persiste únicamente estado, código HTTP, latencia, error y un resumen permitido; no guarda tokens ni cuerpos de respuesta.

## Fuera del alcance de Laravel

El administrador del VPS instala el intermediario dentro de la red autorizada de MSuite. Este repositorio no modifica Docker, rutas, iptables, MSuite ni Nginx. La IP observada `172.18.0.2` no es configuración fija ni API.
