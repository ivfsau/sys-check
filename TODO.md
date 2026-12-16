Vamos con un Monitor y Auditor de Salud de Servidor en Bash/Python (o PHP CLI) con salida limpia y alerta básica. Combina administración de sistemas Linux, scripting real y automatización: es súper útil para entrevistas de SysAdmin/Soporte/Infraestructura, se termina en 2 a 3 horas hoy mismo, y después lo podés escalar todo lo que quieras (hasta convertirlo en un dashboard web o un servicio con systemd).

El Proyecto: sys-pulse (Auditor y Monitor ligero de Linux)

La idea es un script ejecutable que revise el estado crítico de una máquina Linux en segundos, detecte anomalías y genere un reporte claro en terminal y en archivo de log.


# 1) Estructura inicial del repo (15 min)
Creá una carpeta sys-pulse con git inicializado y tres archivos:

sys-pulse.sh (o .py, lo que te resulte más cómodo hoy)

config.env (umbrales configurables, ej: MAX_CPU=85, MAX_DISK=80, MAX_RAM=85)

README.md (qué hace, cómo se corre y ejemplo de salida)

# 2) Recolector de métricas clave (45 min)
Que el script capture y formatee 5 datos reales del sistema:

Uptime y carga promedio (uptime / /proc/loadavg)

Uso de memoria RAM y Swap (free -m)

Espacio en disco de particiones principales (df -h)

Estado de servicios críticos definidos en una lista (ej: ssh, cron, apache2 o postgresql usando systemctl is-active)

Últimos intentos fallidos de SSH (revisando journalctl -u ssh o /var/log/auth.log)

# 3) Evaluación de umbrales y salida limpia (45 min)

Comparar los valores obtenidos contra config.env.

Mostrar en pantalla un resumen con estados claros ([OK], [WARN], [CRIT]).

Guardar esa misma ejecución con fecha y hora en un archivo logs/health.log y devolver un exit code distinto de 0 si hay algún estado crítico (eso en entrevistas de Linux suma muchísimo porque demuestra que sabés integrar scripts con pipelines o tareas programadas).

# 4) Cierre y commit (20 min)

Probá bajar un umbral en config.env (por ejemplo MAX_DISK=10) para verificar que la alerta salta bien.

Escribí un README.md corto con un bloque de código mostrando cómo se ve la salida en consola y hacé tu primer push.

Hoja de ruta para escalar (para guardar en un TODO.md)
Cuando tengas ganas otro día, sin presión, lo hacés crecer por capas:

Nivel 2 (Automatización real): Crear un servicio y un timer de systemd para que corra cada 15 minutos y rote los logs automáticamente con logrotate.

Nivel 3 (Persistencia e historial): Guardar cada chequeo en una base SQLite o PostgreSQL chica para poder consultar picos históricos de consumo.

Nivel 4 (Interfaz web / API): Levantar un endpoint mínimo (en PHP o Python) detrás de Apache/Nginx que lea el último reporte y muestre el estado en el navegador con semáforos.

Nivel 5 (Notificaciones): Enviar un aviso por webhook (Discord o Telegram) únicamente cuando un estado pase de OK a CRIT (evitando spam si sigue caído).