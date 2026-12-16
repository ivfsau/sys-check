# sys-check

Utilidad ligera de monitoreo de salud para servidores y estaciones de trabajo Linux, escrita en **Bash puro** sin dependencias externas. Diseñada para ejecutarse bajo demanda o mediante `cron` / `systemd timers`, generando reportes legibles y códigos de salida estándar para integración con alertas.

## Características

- **Bajo overhead:** Lee métricas directamente de interfaces del kernel (`/proc/loadavg`, `/sys/class/thermal/`) y utilidades estándar (`free`, `df`, `systemctl`, `nproc`).

- **Severidad acumulativa:** Evalúa todos los subsistemas y conserva el estado más crítico detectado (`0 = OK`, `1 = WARNING`, `2 = CRITICAL`).

- **Carga relativa a la arquitectura:** Escala los umbrales de *load average* según la cantidad de núcleos lógicos disponibles (`nproc`).
- **Configuración desacoplada:** Todos los umbrales, servicios a vigilar y rutas de log se definen en `config.env`.
- **Registro persistente:** Guarda cada ejecución con marca de tiempo en `logs/health.log` con permisos restringidos (`750`).

## Métricas monitoreadas

| Recurso | Fuente | Criterio de evaluación |
| :--- | :--- | :--- |
| **Memoria RAM** | `free` | Porcentaje de memoria usada (`WARNING_RAM`, `CRITICAL_RAM`). |
| **Disco (`/`)** | `df /` | Porcentaje de ocupación en la partición raíz (`WARNING_DISK`, `CRITICAL_DISK`). |
| **Carga de CPU** | `/proc/loadavg` + `nproc` | Carga promedio a 1 minuto escalada por cantidad de núcleos (`WARNING_LOAD_MULT`, `CRITICAL_LOAD_MULT`). |
| **Temperatura de CPU** | `/sys/class/thermal/thermal_zone*/temp` | Temperatura máxima detectada entre las zonas térmicas en miligrados (`WARNING_TEMP`, `CRITICAL_TEMP`). |
| **Servicios** | `systemctl is-active` | Verifica que cada unidad listada en `SERVICES` esté activa (`CRITICAL` si está caída o no existe). |

## Estructura del proyecto

sys-check/
├── sys-check.sh    # Script principal de monitoreo
├── config.env      # Umbrales y parámetros configurables
├── .gitignore      # Excluye logs dinámicos del control de versiones
└── logs/           # Directorio generado automáticamente (logs/health.log)

# Ejemplo de salida:
==========================================
REPORTE SYS-PULSE - 2026-12-16 14:29:04
Host: PC-01 | Uptime: up 1 hour, 2 minutes
==========================================
[OK]   Uso de RAM: 11%
[OK]   Uso de Disco (/): 19%
[OK]   Load 1m: 0.00 en 4 NUCLEOS
[OK]   Temperatura de CPU: 59,0°C
[OK]   Servicio 'cron': activo
[OK]   Servicio 'ssh': activo
Estado final de salida: 0

## Instalación y uso

Clonar el repositorio:

git clone git@github.com:ivfsau/sys-check.git
cd sys-check

Dar permisos de ejecución y ajustar configuración:

chmod +x sys-check.sh
nano config.env

Ejecutar el chequeo:

./sys-check.sh

## Automatización con cron y rotación de logs (logrotate)

1. Ejecución periódica cada 15 minutos con cron

# Editá el crontab del usuario con crontab -e y agregá:

PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
*/15 * * * * /home/ivan/Documentos/sys_check/sys-pulse.sh >/dev/null 2>&1

(no olvides dejar un espacio antes de cerrar el crontab.)

2. Rotación de logs/health.log rootless:

# Creá los directorios de configuración y estado para el usuario:

mkdir -p ~/.config/logrotate ~/.local/state/logrotate

# Creá ~/.config/logrotate/sys-check.conf:

[DIR]/sys_check/logs/health.log {
    weekly
    rotate 8
    compress
    delaycompress
    missingok
    notifempty
    copytruncate
}

# Probar en modo debug o forzá una rotación usando la ruta completa /usr/sbin/logrotate:

/usr/sbin/logrotate -d --state ~/.local/state/logrotate/status ~/.config/logrotate/sys-check.conf
/usr/sbin/logrotate -f --state ~/.local/state/logrotate/status ~/.config/logrotate/sys-check.conf

# Programá la revisión diaria en crontab -e:

5 0 * * * /usr/sbin/logrotate --state [DIR]/.local/state/logrotate/status [DIR]/.config/logrotate/

## Guardado en SQLite:

sudo apt update && sudo apt install -y sqlite3

La tabla se creará automaticamente.
Consultas:

SELECT
    host,
    MAX(mem_pct)  AS peak_ram_pct,
    MAX(disk_pct) AS peak_disk_pct,
    MAX(carga_1m)  AS peak_load_1m,
    MAX(temp_c)   AS peak_temp_c,
    COUNT(*)      AS total_runs
FROM checks
GROUP BY host;

SELECT
    substr(time, 1, 10)        AS  dia,
    ROUND(AVG(mem_pct), 1)     AS avg_ram,
    MAX(mem_pct)               AS max_ram,
    ROUND(AVG(temp_c), 1)      AS avg_temp,
    MAX(temp_c)                AS max_temp
FROM checks
GROUP BY dia
ORDER BY dia DESC;