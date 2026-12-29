#!/bin/bash
# Dicho con Amor 3 - Inicia la tienda en la Mac. La primera vez crea la base de datos.
cd "$(dirname "$0")" || exit 1
export PATH="/opt/homebrew/bin:/usr/local/bin:$HOME/.homebrew/bin:$PATH"
fin(){ echo; echo "$1"; read -r -p "Presiona Enter para cerrar..."; exit 1; }

command -v php >/dev/null     || fin "Falta PHP. Instala Homebrew (https://brew.sh) y ejecuta: brew install php mariadb"
command -v mariadb >/dev/null || fin "Falta MariaDB. Ejecuta: brew install mariadb"

if ! mariadb-admin ping >/dev/null 2>&1; then
  echo "Iniciando MariaDB..."; brew services start mariadb; sleep 5
fi

BD=dicho_con_amor_ia
mariadb -e "CREATE DATABASE IF NOT EXISTS $BD CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'dca_ia'@'localhost' IDENTIFIED BY 'dca_local_2026';
GRANT ALL PRIVILEGES ON $BD.* TO 'dca_ia'@'localhost';" || fin "No se pudo crear la base de datos. Revisa LEEME_PRIMERO.txt"
if ! mariadb "$BD" -N -e "SELECT 1 FROM productos LIMIT 1" 2>/dev/null | grep -q 1; then
  echo "Primera vez: cargando los productos..."
  mariadb --default-character-set=utf8mb4 "$BD" < config/dicho_con_amor.sql || fin "No se pudo importar config/dicho_con_amor.sql"
fi

PORT=8092
while lsof -nP -iTCP:"$PORT" -sTCP:LISTEN >/dev/null 2>&1; do PORT=$((PORT+1)); done
echo; echo "Tienda: http://127.0.0.1:$PORT/"; echo "Admin:  http://127.0.0.1:$PORT/admin/login.php"
echo "Deja esta ventana abierta. Para apagar: Control + C"; echo
[ -z "$SIN_NAVEGADOR" ] && ( sleep 2; open "http://127.0.0.1:$PORT/" ) &
exec php -d display_errors=0 -d display_startup_errors=0 -S 127.0.0.1:"$PORT" -t .
