# Desinstalación de Yaxun

El paquete `Yaxun.zip` y el directorio desplegado incluyen la herramienta `uninstall`:

```bash
sudo python3 /home/xc_vm/uninstall --dry-run   # muestra qué se eliminaría
sudo python3 /home/xc_vm/uninstall             # desinstalación interactiva
```

Elimina servicios systemd, crons del sistema, bases de datos asociadas (opcionalmente conservando copias de seguridad) y el árbol de ejecución.
