#!/usr/bin/env bash

set -euo pipefail

# 1. Cargar configuración
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CONFIG_FILE="$SCRIPT_DIR/config.env"

if [[ ! -f "$CONFIG_FILE" ]]; then
    echo "[ERROR] $CONFIG_FILE no se encontró" >&2
    exit 2
fi
source "$CONFIG_FILE"

# Variable de estado global (0=OK, 1=WARNING, 2=CRITICAL)

EXIT_STATUS=0
TIMESTAMP=$(date "+%Y-%m-%d %H:%M:%S")

# Funciones Auxiliares:

# Define si el  new status es más grave que el anterior. Ej: RAM en 1(WARNING) 1>0 => nuevo EXIT_STATUS = 1.

set_status() 
{
    local level=$1
    if [[ $level -gt $EXIT_STATUS ]]; then #Recordar que gt es greater than $level > $exit_status
        EXIT_STATUS=$level
    fi
}

#Grabando el Log:

log_line()
{
    echo "$1" | tee -a "$SCRIPT_DIR/$LOG_FILE"
}

# Corroboro directorio y por supuesto permisos:

mkdir -p -m 750 "$SCRIPT_DIR/logs"
log_line "=========================================="
log_line "REPORTE SYS-PULSE - $TIMESTAMP"
log_line "Host: $(hostname) | Uptime: $(uptime -p)"
log_line "=========================================="

# 2. Chequeo de Memoria RAM

MEM_PCT=$(free | awk '/Mem:/ {printf("%.0f", $3/$2 * 100)}')

if [[ $MEM_PCT -ge $CRITICAL_RAM ]]; then
    log_line "[CRITICAL] Uso de RAM: ${MEM_PCT}% (Umbral: ${CRITICAL_RAM}%)"
    set_status 2
elif [[ $MEM_PCT -ge $WARNING_RAM ]]; then
    log_line "[WARNING] Uso de RAM: ${MEM_PCT}% (Umbral: ${WARNING_RAM}%)"
    set_status 1
else
    log_line "[OK]   Uso de RAM: ${MEM_PCT}%"
fi

# 3. Chequeo de Disco (partición raíz /)

DISK_PCT=$(df / | awk 'NR==2 {gsub("%",""); print $5}')

if [[ $DISK_PCT -ge $CRITICAL_DISK ]]; then
    log_line "[CRITICAL] Uso de Disco (/): ${DISK_PCT}% (Umbral: ${CRITICAL_DISK}%)"
    set_status 2
elif [[ $DISK_PCT -ge $WARNING_DISK ]]; then
    log_line "[WARNING] Uso de Disco (/): ${DISK_PCT}% (Umbral: ${WARNING_DISK}%)"
    set_status 1
else
    log_line "[OK]   Uso de Disco (/): ${DISK_PCT}%"
fi

# 4. Chequeo de CPU:

CARGA_1M=$(awk '{print $1}' /proc/loadavg) #CARGA DE 1 MINUTO
NUCLEOS=$(nproc)

CARGA_X100=$(awk -v l="$CARGA_1M" 'BEGIN {printf("%.0f", l * 100)}')
WARNING_X100=$((NUCLEOS * WARNING_LOAD_MULT * 100))
CRITICAL_X100=$((NUCLEOS * CRITICAL_LOAD_MULT * 100 ))

if [[ $CARGA_X100 -ge $CRITICAL_X100 ]]; then
    log_line "[CRITICAL] CARGA 1m: ${CARGA_1M} en ${NUCLEOS} NUCLEOS"
    set_status 2
elif [[ $CARGA_X100 -ge $WARNING_X100 ]]; then
    log_line "[WARNING] Load 1m: ${CARGA_1M} en ${NUCLEOS} NUCLEOS"
    set_status 1
else
    log_line "[OK]   Load 1m: ${CARGA_1M} en ${NUCLEOS} NUCLEOS"
fi

# Temperatura:

TEMP_C=$(cat /sys/class/thermal/thermal_zone*/temp 2>/dev/null | awk '
    BEGIN { max = -1 }
    $1 ~ /^-?[0-9]+$/ && $1 > 0 {
        if ($1 > max) max = $1
    }
    END {
        if (max >= 0) print max
    }'|| true)

if [[ -z "$TEMP_C" ]]; then
    log_line "[WARNING] Temperatura de CPU: no disponible"
    set_status 1
else
    TEMP_LECTURA=$(awk -v t="$TEMP_C" 'BEGIN { printf("%.1f", t / 1000) }')
    if [[ $TEMP_C -ge $CRITICAL_TEMP ]]; then
        log_line "[CRITICAL] Temperatura de CPU: ${TEMP_LECTURA}°C"
        set_status 2
    elif [[ $TEMP_C -ge $WARNING_TEMP ]]; then
        log_line "[WARNING] Temperatura de CPU: ${TEMP_LECTURA}°C"
        set_status 1
    else
        log_line "[OK]   Temperatura de CPU: ${TEMP_LECTURA}°C"
    fi
fi

# 5. Chequeo de Servicios

for svc in $SERVICES; do
    if systemctl is-active --quiet "$svc"; then
        log_line "[OK]   Servicio '$svc': activo"
    else
        log_line "[CRIT] Servicio '$svc': INACTIVO o no encontrado"
        set_status 2
    fi
done

log_line "Estado final de salida: $EXIT_STATUS"
log_line ""

exit $EXIT_STATUS