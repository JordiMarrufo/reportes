# Integración Laravel con MSuite

Laravel solo llama al intermediario REST local. No habla con puertos internos de MSuite, no ejecuta Docker y no necesita acceso a `docker.sock`.

## Variables

Copiar las variables `MSUITE_*` de `.env.example` al entorno del servidor. Mantener `MSUITE_ENABLED=false` y `BITEL_CONNECTION_MODE=mock` hasta que el administrador instale y autorice el intermediario. `MSUITE_BRIDGE_URL` debe apuntar a loopback o HTTPS; `18080` es únicamente el puerto propuesto. El token debe ser aleatorio, privado y suministrado por el administrador. No fijar la IP dinámica del contenedor.

Para habilitar el adaptador real se requiere configurar ambas opciones (`BITEL_CONNECTION_MODE=real` y `MSUITE_ENABLED=true`) junto con la URL y el token. Desplegar la configuración únicamente después de validar el puente en el entorno autorizado. La capa reporta estado del puente; solo el intermediario puede confirmar los estados privados que realmente compruebe.

Laravel aplica timeout, TLS verificable por defecto, evita redirecciones automáticas y no permite elegir URL de destino en cada solicitud. Los destinos pertenecen a la lista autorizada administrada en `bitel_systems`.

## Fuera del alcance de Laravel

El administrador del VPS instala el intermediario dentro de la red autorizada de MSuite. Este repositorio no modifica Docker, rutas, iptables, MSuite ni Nginx. La IP observada `172.18.0.2` no es configuración fija ni API.
