# Empaquetado y despliegue de Yaxun

Este directorio contiene el instalador, las herramientas de mantenimiento y el empaquetador de releases de **Yaxun**.

## Herramientas principales

- `build/build-release.sh` — Construye `xc_vm.tar.gz`, **`Yaxun.zip`** y `hashes.md5` en `dist/`.
- `build/install` — Instalador multi-distribución (`Ubuntu 20.04/22.04/24.04`, `Debian 11/12`, `Rocky/Alma 8/9`).
- `build/doctor` — Verificación e inicialización asistida de una instalación activa.
- `build/repair-database` — Reparación de bases de datos y permisos MariaDB/MySQL.
- `build/uninstall` — Desinstalador interactivo de Yaxun.
- `build/verify-release.py` — Verificación de integridad de un release publicado (`Yaxun.zip` + runtime por distribución).
- `build/publish-to-yaxun-panel.sh` — Publica un árbol limpio de 1 solo commit hacia un repositorio destino (por defecto `TalaveraSama/yaxun_panel`).

## Publicar un nuevo release

1. Actualiza `YAXUN_VERSION` en `Core/Config/AppConfig.php` (por ejemplo `2.7.20`).
2. Haz commit y push, y crea el tag correspondiente (`2.7.20`): el workflow `.github/workflows/build-release.yml` valida todos los archivos PHP/INI/Python, construye **`Yaxun.zip`** + `xc_vm.tar.gz` + `hashes.md5` y publica el release automáticamente.
