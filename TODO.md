El Proyecto: sys-check (Auditor y Monitor ligero de Linux)

La idea es un script ejecutable que revise el estado crítico de una máquina Linux en segundos, detecte anomalías y genere un reporte claro en terminal y en archivo de log.

# 1) Recolector de métricas clave (45 min)

Que el script capture y formatee 5 datos reales del sistema:
Uptime y carga promedio (uptime / /proc/loadavg)
Uso de memoria RAM y Swap (free -m)
Espacio en disco de particiones principales (df -h)
Estado de servicios críticos definidos en una lista (ej: ssh, cron, apache2 o postgresql usando systemctl is-active)
Últimos intentos fallidos de SSH (revisando journalctl -u ssh o /var/log/auth.log)

# 2) Evaluación de umbrales y salida limpia (45 min)
Comparar los valores obtenidos contra config.env.
Mostrar en pantalla un resumen con estados claros ([OK], [WARN], [CRIT]).
Guardar esa misma ejecución con fecha y hora en un archivo logs/health.log y devolver un exit code distinto de 0 si hay algún estado crítico.


# Proximo:

Nivel 2 (Automatización real): Crear un servicio y un timer de systemd para que corra cada 15 minutos y rote los logs automáticamente con logrotate.

Nivel 3 (Persistencia e historial): Guardar cada chequeo en una base SQLite o PostgreSQL chica para poder consultar picos históricos de consumo.

Nivel 4 (Interfaz web / API): Levantar un endpoint mínimo (en PHP o Python) detrás de Apache/Nginx que lea el último reporte y muestre el estado en el navegador con semáforos.

Nivel 5 (Notificaciones): Enviar un aviso por webhook (Discord o Telegram) únicamente cuando un estado pase de OK a CRIT (evitando spam si sigue caído).