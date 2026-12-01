#!/usr/bin/env bash
#
# Publica ÚNICAMENTE el código nuevo de Yaxun (1 solo commit limpio en `main`,
# sin historial previo de XC_VM y apuntando a TalaveraSama/yaxun_panel) hacia:
#   https://github.com/TalaveraSama/yaxun_panel
#
# Uso:
#   bash build/publish-to-yaxun-panel.sh                 # empuja main + dispara mirror y release
#   bash build/publish-to-yaxun-panel.sh --code-only     # empuja solo la rama main
#   bash build/publish-to-yaxun-panel.sh --out /tmp/out  # genera el repo limpio en disco sin hacer push

set -euo pipefail

TARGET_REPO="${TARGET_REPO:-TalaveraSama/yaxun_panel}"
TARGET_URL="${TARGET_URL:-https://github.com/${TARGET_REPO}.git}"
BRANCH="${BRANCH:-main}"
CODE_ONLY=0
OUT=""

while [ $# -gt 0 ]; do
  case "$1" in
    --code-only) CODE_ONLY=1; shift ;;
    --out)       OUT="$2"; shift 2 ;;
    -h|--help)   sed -n '2,11p' "${BASH_SOURCE[0]}"; exit 0 ;;
    *) echo "Argumento desconocido: $1" >&2; exit 2 ;;
  esac
done

REPO_ROOT=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
cd "$REPO_ROOT"

WORK=$(mktemp -d /tmp/yaxun-panel-pub-XXXXXX)
trap 'rm -rf "$WORK"' EXIT

if [ -n "$OUT" ]; then
  mkdir -p "$OUT"
  TREE=$(cd "$OUT" && pwd)
else
  TREE="$WORK/tree"
  mkdir -p "$TREE"
fi

EXCLUDE_RE='^(\.gitattributes$|dist/|bin/'\
'|backup_[0-9_-]*\.sql$|backups/'\
'|config\.enc$|install_id$|signals\.last$|sysctl\.on$'\
'|Modules/[^/]*\.backup\.[^/]*/'\
'|tmp/(cidr|cache|crons|logs)/|tmp/crontab$|tmp/[^/]*\.log$)'

copied=0
while IFS= read -r f; do
  case "$f" in '') continue ;; esac
  if [[ $f =~ $EXCLUDE_RE ]]; then continue; fi
  mkdir -p "$TREE/$(dirname "$f")"
  cp -a "$REPO_ROOT/$f" "$TREE/$f"
  copied=$((copied + 1))
done < <(git -C "$REPO_ROOT" ls-files)
echo "==> Copiados $copied archivos limpios a $TREE"

TARGET_REPO="$TARGET_REPO" TREE="$TREE" python3 - <<'PY'
import os

tree = os.environ["TREE"]
owner, repo = os.environ["TARGET_REPO"].split("/", 1)

p_cfg = os.path.join(tree, "Core/Config/AppConfig.php")
cfg = open(p_cfg, "r", encoding="utf-8").read()
cfg = cfg.replace("define('GIT_REPO_MAIN',   'fork_xc_vm');", f"define('GIT_REPO_MAIN',   '{repo}');")
cfg = cfg.replace("define('GIT_REPO_BIN',    'fork_xc_vm');", f"define('GIT_REPO_BIN',    '{repo}');")
cfg = cfg.replace("define('GIT_OWNER',       'TalaveraSama');", f"define('GIT_OWNER',       '{owner}');")
for k in ("GIT_OWNER_MAIN", "GIT_OWNER_BIN", "GIT_OWNER_UPDATE", "GIT_OWNER_PROXY"):
    cfg = cfg.replace(f"define('{k}',", f"define('{k}',").replace("'TalaveraSama'", f"'{owner}'")
open(p_cfg, "w", encoding="utf-8").write(cfg)

p_inst = os.path.join(tree, "build/install")
inst = open(p_inst, "r", encoding="utf-8").read()
inst = inst.replace(
    'BINARIES_SOURCES = [\n    ("TalaveraSama", "fork_xc_vm"),',
    f'BINARIES_SOURCES = [\n    ("{owner}", "{repo}"),\n    ("TalaveraSama", "fork_xc_vm"),'
)
inst = inst.replace(
    'PANEL_SOURCES = [\n    ("TalaveraSama", "fork_xc_vm"),',
    f'PANEL_SOURCES = [\n    ("{owner}", "{repo}"),\n    ("TalaveraSama", "fork_xc_vm"),'
)
inst = inst.replace(
    "https://github.com/TalaveraSama/fork_xc_vm/releases",
    f"https://github.com/{owner}/{repo}/releases"
)
inst = inst.replace("XC_VM-Installer/1.0", "Yaxun-Installer/1.0")
open(p_inst, "w", encoding="utf-8").write(inst)
compile(inst, p_inst, "exec")

for rel_path, old, new in [
    ("build/verify-release.py", 'default="fork_xc_vm"', f'default="{repo}"'),
    ("build/make-offline-bundle.sh", 'REPO="${REPO:-fork_xc_vm}"', f'REPO="${{REPO:-{repo}}}"'),
    ("build/publish-source-to-fork.sh", 'FORK=${FORK:-TalaveraSama/fork_xc_vm}', f'FORK=${{FORK:-{owner}/{repo}}}'),
    ("build/setup-fork.sh", 'FORK=${FORK:-TalaveraSama/fork_xc_vm}', f'FORK=${{FORK:-{owner}/{repo}}}'),
    (".github/workflows/mirror.yml", '--title "XC_VM binaries $TAG"', '--title "Yaxun binaries $TAG"'),
]:
    fp = os.path.join(tree, rel_path)
    if os.path.isfile(fp):
        t = open(fp, "r", encoding="utf-8").read()
        open(fp, "w", encoding="utf-8").write(t.replace(old, new))

for dp, _, fns in os.walk(tree):
    for fn in fns:
        if fn.endswith((".php", ".md")) and fn != "HANDOFF.md":
            fp = os.path.join(dp, fn)
            t = open(fp, "r", encoding="utf-8", errors="ignore").read()
            if "TalaveraSama/fork_xc_vm" in t:
                open(fp, "w", encoding="utf-8").write(t.replace("TalaveraSama/fork_xc_vm", f"{owner}/{repo}"))

readme = f"""# Yaxun Panel

Panel de gestión de streaming IPTV/OTT **Yaxun** (`Yaxun\\\\`), con endurecimiento integral de seguridad y módulos integrados (**Flussonic**, **Plex**, **Watch** y **Ministra**).

## Instalación rápida

En un servidor limpio **Ubuntu 22.04 / 24.04** o **Debian 12**:

```bash
sudo apt update && sudo apt full-upgrade -y
sudo apt install -y curl wget python3 unzip

wget -O Yaxun.zip https://github.com/{owner}/{repo}/releases/latest/download/Yaxun.zip
unzip Yaxun.zip
sudo python3 install
```

## Estructura del código (`Yaxun\\\\`)

- `Core/` — Núcleo PSR-4 (`Yaxun\\\\Core\\\\*`), seguridad HTTP/CSRF (`Core/Security/RequestSecurity.php`), adaptador de runtime nativo (`Core/Runtime/NativeRuntime.php`) y puente de compatibilidad (`Core/Runtime/AutoloadBridge.php`).
- `Domain/` — Servicios de negocio (`Stream`, `Line`, `Vod`, `Epg`, `Server`, `User`, `Branding`).
- `Infrastructure/` — Inicialización por ámbito (`admin`, `reseller`, `player`, `streaming`), base de datos, caché, señales y Redis.
- `Public/` — Front Controller, controladores HTTP/API, vistas y recursos estáticos (`window.Yaxun`).
- `Cli/` — Consola unificada (`console.php`), daemons y tareas cron (`Yaxun[...]`).
- `Streaming/` — Autenticación de líneas, generación HLS, codecs y entrega en vivo/VOD/timeshift.
- `Modules/` — Módulos oficiales integrados bajo `Yaxun\\\\Module\\\\*` y paquetes en `modules_archives/`.

## Licencia

GNU Affero General Public License v3.0 (`AGPL-3.0`).
"""
open(os.path.join(tree, "README.md"), "w", encoding="utf-8").write(readme)
PY

VERSION=$(sed -nE "s/.*define\('(YAXUN|XC_VM)_VERSION', *'([^']+)'\).*/\2/p" "$TREE/Core/Config/AppConfig.php" | head -1)

cd "$TREE"
git init -q
git symbolic-ref HEAD "refs/heads/$BRANCH"
git config user.name "$(git -C "$REPO_ROOT" config user.name || echo 'TalaveraSama')"
git config user.email "$(git -C "$REPO_ROOT" config user.email || echo 'noreply@users.noreply.github.com')"
git add -A
git commit -q -m "Yaxun ${VERSION}: código inicial oficial de Yaxun Panel"

echo "==> Commit único listo ($(git ls-files | wc -l) archivos, 0 historial legado)"

if [ -n "$OUT" ]; then
  echo "==> Árbol generado en: $TREE"
  exit 0
fi

echo "==> Empujando rama '$BRANCH' a $TARGET_URL ..."
git push --force "$TARGET_URL" "HEAD:refs/heads/$BRANCH"

if [ "$CODE_ONLY" -eq 0 ]; then
  echo "==> Sembrando binarios y capa base en $TARGET_REPO ..."
  git tag -f "seed-binaries-29062026"
  git tag -f "seed-base-${VERSION}"
  git push --force "$TARGET_URL" "refs/tags/seed-binaries-29062026" "refs/tags/seed-base-${VERSION}"
  echo "==> Nota: cuando terminen los workflows 'Mirror upstream base archive' y 'Mirror upstream binaries' en GitHub Actions, ejecuta:"
  echo "    git push $TARGET_URL HEAD:refs/tags/${VERSION}"
fi
