# Respaldos automáticos de base de datos

## Horario

| Tarea | Día | Hora (Bolivia) | Comando |
|-------|-----|----------------|---------|
| Respaldo de base de datos | Sábado | 10:30 | `backup:run` (con modo mantenimiento) |
| Limpieza de respaldos antiguos | Sábado | 11:00 | `backup:clean` |

## Zona horaria

La zona horaria se configura en `config/backup.php` mediante la variable de entorno
`BACKUP_ZONA_HORARIA` (por defecto `America/La_Paz`). Esta zona horaria se usa
**solo para programar** las tareas; no afecta `config('app.timezone')`, que permanece en `UTC`.

Para cambiarla, edita `.env` (no `.env.example`):

```
BACKUP_ZONA_HORARIA=America/La_Paz
```

## Respaldos con modo mantenimiento (opción segura)

Para evitar inconsistencias mientras un estudiante sube una tarea o interactúa con la base
de datos, existe un script que envuelve el respaldo en modo mantenimiento de Laravel:

### `scripts/backup_with_maintenance.bat`

Este script ejecuta en orden:

1. `php artisan down` — Cierra la aplicación al público (error 503).
2. `php artisan backup:run` — Genera el respaldo `.sql` mientras nadie escribe en la BD.
3. `php artisan up` — Vuelve a abrir la aplicación normalmente.

**Duración estimada:** depende del tamaño de la base de datos. Para un proyecto escolar
típico, suele tardar entre 1 y 60 segundos. La web solo está fuera de línea durante ese
tiempo.

### Archivo creado

- `scripts/backup_with_maintenance.bat` — script que ejecuta down → backup:run → up.

## Configuración del Programador de tareas de Windows

### 1. Tarea recurrente (`E-learning Scheduler`)

Revisa cada minuto si hay tareas programadas pendientes.

1. Abre el **Programador de tareas** (`taskschd.msc`).
2. Selecciona **Crear tarea básica...**
3. **Nombre:** `E-learning Scheduler`
4. **Descripción:** Ejecuta las tareas programadas de Laravel (respaldos y limpieza semanales).
5. **Desencadenador:** Diario, repetir cada 1 minuto, durante tiempo indefinido.
   - Si la interfaz no permite "indefinidamente", usa la consola:
     ```cmd
     schtasks /CREATE /TN "E-learning Scheduler" /SC MINUTE /MO 1 /TR "\"C:\ruta\al\proyecto\E-learning\scripts\scheduler.bat\"" /F
     ```
6. **Acción:** Iniciar un programa.
   - Programa o script: `C:\...\E-learning\scripts\scheduler.bat`
   - Iniciar en: `C:\...\E-learning`
7. **Configuración:**
   - "Si la tarea ya se está ejecutando, no iniciar una nueva instancia."
   - Ejecutar solo cuando el usuario haya iniciado sesión.

### 2. Tarea de respaldo con mantenimiento

Si quieres que el respaldo semanal entre en modo mantenimiento automáticamente:

1. Crea una **nueva tarea básica** en el Programador de tareas.
2. **Nombre:** `E-learning Respaldo Mantenimiento`
3. **Desencadenador:** Semanal, sábado, 10:30 AM.
4. **Acción:** Iniciar un programa.
   - Programa o script: `C:\...\E-learning\scripts\backup_with_maintenance.bat`
   - Iniciar en: `C:\...\E-learning`
5. **Configuración:**
   - "Si la tarea ya se está ejecutando, no iniciar una nueva instancia."
   - Ejecutar solo cuando el usuario haya iniciado sesión.

### 3. Ejecutar sin ventana de consola

Si no quieres que aparezca una ventana negra, crea un archivo
`scripts/scheduler.vbs` (o `backup_with_maintenance.vbs`) con este contenido:

```vbs
Set objShell = CreateObject("WScript.Shell")
objShell.Run """scripts\backup_with_maintenance.bat""", 0, False
```

Y apunta la acción de la tarea al `.vbs` en lugar del `.bat`.

### 4. Verificar la tarea

```cmd
schtasks /Query /TN "E-learning Scheduler" /V /FO LIST
schtasks /Run /TN "E-learning Scheduler"
```

Revisa el log generado:

```
storage\logs\scheduler.log
storage\logs\backups.log
```

## Comandos de Laravel para verificar y probar

```bash
# Listar todas las tareas programadas (debe mostrar backup:run y backup:clean)
php artisan schedule:list

# Ejecutar el respaldo manualmente (sin modo mantenimiento)
php artisan backup:run

# Ejecutar el respaldo con modo mantenimiento (simula lo que hace el .bat)
php artisan down --message="Respaldo programado, sistema en mantenimiento temporal."
php artisan backup:run
php artisan up

# Limpieza con vista previa (no borra nada)
php artisan backup:clean --keep=3 --dry-run

# Limpieza real: conserva las últimas 3 copias
php artisan backup:clean --keep=3
```

## Retención

- Se conservan las últimas **8** copias por defecto (`BACKUP_CONSERVAR=8`).
- Los archivos `subido_*` (subidos manualmente por el usuario) **nunca se borran**.
- Nunca se borra el respaldo más reciente.

## Recomendaciones operativas

1. Descarga el `.sql` generado periódicamente a OneDrive, Google Drive o un USB. El
   respaldo en la misma PC no protege de una falla del disco.
2. Prueba una restauración en una base de datos temporal, nunca directamente sobre
   `proyecto_e_learning`.
3. Si la PC está apagada a las 10:30 del sábado, el respaldo no se ejecuta esa semana.
   Elige otra hora o deja la PC encendida.
4. El respaldo necesita MySQL corriendo. La tarea de Windows no inicia XAMPP.
5. Si el script falla entre `down` y `up`, la web quedará en modo mantenimiento hasta
   que ejecutes manualmente `php artisan up`.

## Archivos creados

- `config/backup.php` — configuración de zona horaria y cantidad a conservar.
- `app/Console/Commands/CleanBackups.php` — comando `backup:clean`.
- `routes/console.php` — tareas programadas (semanales) agregadas sin eliminar la existente.
- `scripts/scheduler.bat` — script que ejecuta `schedule:run`.
- `scripts/backup_with_maintenance.bat` — script que ejecuta down → backup:run → up.
- `tests/Feature/Console/BackupCleanTest.php` — pruebas del comando de limpieza.
- `resources/views/admin/backups/index.blade.php` — nota informativa agregada.
- `.env.example` — variables `BACKUP_*` documentadas (comentados).
