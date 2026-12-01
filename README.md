# Yaxun Panel

Panel de gestión de streaming IPTV/OTT **Yaxun** (`Yaxun\`), con endurecimiento integral de seguridad y módulos oficiales integrados (**Flussonic**, **Plex**, **Watch** y **Ministra**).

## Instalación rápida

En un servidor limpio **Ubuntu 22.04 / 24.04** o **Debian 12**:

```bash
sudo apt update && sudo apt full-upgrade -y
sudo apt install -y curl wget python3 unzip

wget -O Yaxun.zip https://github.com/TalaveraSama/fork_xc_vm/releases/latest/download/Yaxun.zip
unzip Yaxun.zip
sudo python3 install
```

## Arquitectura del código (`Yaxun\`)

- `Core/` — Núcleo PSR-4 (`Yaxun\Core\*`), seguridad HTTP/CSRF (`Core/Security/RequestSecurity.php`), adaptador de runtime nativo (`Core/Runtime/NativeRuntime.php`) y puente de compatibilidad (`Core/Runtime/AutoloadBridge.php`).
- `Domain/` — Servicios de negocio (`Stream`, `Line`, `Vod`, `Epg`, `Server`, `User`, `Branding`).
- `Infrastructure/` — Inicialización por ámbito (`admin`, `reseller`, `player`, `streaming`), base de datos, caché, señales y Redis.
- `Public/` — Front Controller, controladores HTTP/API, vistas y recursos estáticos (`window.Yaxun`).
- `Cli/` — Consola unificada (`console.php`), daemons y tareas cron (`Yaxun[...]`).
- `Streaming/` — Autenticación de líneas, generación HLS, codecs y entrega en vivo/VOD/timeshift.
- `Modules/` — Módulos integrados bajo `Yaxun\Module\*` (`Flussonic`, `Plex`, `Watch`, `Ministra`) y paquetes instalables en `modules_archives/`.
- `ministra/` — Portal STB integrado.

## Herramientas de mantenimiento (incluidas en `Yaxun.zip` y `/home/xc_vm/`)

- `sudo python3 install` — Instalador multi-distribución de Yaxun.
- `sudo python3 doctor` / `sudo python3 doctor --fix` — Diagnóstico y reparación de permisos, servicios, crons y módulos.
- `sudo python3 repair-database` — Creación/reparación de esquema MySQL/MariaDB y credenciales.
- `sudo python3 uninstall` — Desinstalación limpia del panel.

## Licencia

GNU Affero General Public License v3.0 (`AGPL-3.0`).
