# sys-pulse (`sys-check`)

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