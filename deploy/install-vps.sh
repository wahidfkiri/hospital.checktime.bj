#!/usr/bin/env bash
#
# Installe la planification des envois Checktime sur un VPS Ubuntu.
#
#   sudo bash deploy/install-vps.sh [/chemin/vers/application] [utilisateur]
#
# Met en place :
#   - une entrée cron appelant l'ordonnanceur Laravel chaque minute ;
#   - un service systemd maintenant un worker de file permanent ;
#   - la rotation des journaux.
#
# Le script est idempotent : le relancer ne crée pas de doublon.

set -euo pipefail

APP_DIR="${1:-/var/www/checktime}"
APP_USER="${2:-www-data}"
LOG_DIR="/var/log/checktime"
SERVICE_NAME="checktime-queue"

rouge()  { printf '\033[0;31m%s\033[0m\n' "$*"; }
vert()   { printf '\033[0;32m%s\033[0m\n' "$*"; }
info()   { printf '\033[0;36m%s\033[0m\n' "$*"; }

# ---- Contrôles préalables ---------------------------------------------------

if [[ $EUID -ne 0 ]]; then
  rouge "Ce script doit être exécuté avec sudo."
  exit 1
fi

if [[ ! -f "${APP_DIR}/artisan" ]]; then
  rouge "Aucun fichier artisan dans ${APP_DIR}."
  rouge "Indiquez le chemin réel : sudo bash $0 /chemin/vers/application"
  exit 1
fi

if ! id "${APP_USER}" &>/dev/null; then
  rouge "L'utilisateur ${APP_USER} n'existe pas."
  exit 1
fi

PHP_BIN="$(command -v php || true)"

if [[ -z "${PHP_BIN}" ]]; then
  rouge "PHP est introuvable dans le PATH."
  exit 1
fi

info "Application : ${APP_DIR}"
info "Utilisateur : ${APP_USER}"
info "PHP         : ${PHP_BIN} ($(${PHP_BIN} -r 'echo PHP_VERSION;'))"
echo

# ---- Journaux ---------------------------------------------------------------

mkdir -p "${LOG_DIR}"
chown "${APP_USER}:${APP_USER}" "${LOG_DIR}"
vert "✓ Répertoire de journaux : ${LOG_DIR}"

cat > /etc/logrotate.d/checktime <<EOF
${LOG_DIR}/*.log {
    weekly
    rotate 8
    compress
    missingok
    notifempty
    copytruncate
    su ${APP_USER} ${APP_USER}
}
EOF
vert "✓ Rotation des journaux configurée"

# ---- Ordonnanceur Laravel (cron) -------------------------------------------

CRON_LINE="* * * * * cd ${APP_DIR} && ${PHP_BIN} artisan schedule:run >> ${LOG_DIR}/scheduler.log 2>&1"

# On repart de la crontab existante en retirant nos anciennes lignes.
EXISTANT="$(crontab -u "${APP_USER}" -l 2>/dev/null | grep -v 'artisan schedule:run' || true)"

printf '%s\n%s\n' "${EXISTANT}" "${CRON_LINE}" | sed '/^$/d' | crontab -u "${APP_USER}" -
vert "✓ Entrée cron installée pour ${APP_USER}"

# ---- Worker de file (systemd) ----------------------------------------------

cat > "/etc/systemd/system/${SERVICE_NAME}.service" <<EOF
[Unit]
Description=Checktime — worker de la file d'attente
After=network.target mysql.service

[Service]
Type=simple
User=${APP_USER}
Group=${APP_USER}
WorkingDirectory=${APP_DIR}
ExecStart=${PHP_BIN} ${APP_DIR}/artisan queue:work --queue=default --sleep=3 --tries=3 --timeout=120 --max-time=3600
Restart=always
RestartSec=5
StartLimitIntervalSec=0
StandardOutput=append:${LOG_DIR}/queue.log
StandardError=append:${LOG_DIR}/queue-error.log

[Install]
WantedBy=multi-user.target
EOF

systemctl daemon-reload
systemctl enable "${SERVICE_NAME}" >/dev/null
systemctl restart "${SERVICE_NAME}"
vert "✓ Service ${SERVICE_NAME} actif"

# ---- Avertissement sur le double worker ------------------------------------

echo
if grep -qE '^QUEUE_WORKER_VIA_SCHEDULER=false' "${APP_DIR}/.env" 2>/dev/null; then
  vert "✓ QUEUE_WORKER_VIA_SCHEDULER=false : un seul worker, correct."
else
  rouge "⚠  ACTION REQUISE"
  rouge "   Ajoutez cette ligne dans ${APP_DIR}/.env :"
  rouge ""
  rouge "       QUEUE_WORKER_VIA_SCHEDULER=false"
  rouge ""
  rouge "   Sans elle, l'ordonnanceur lance un second worker chaque minute."
  rouge "   Deux workers en parallèle contournent l'espacement des envois"
  rouge "   Mailtrap et provoquent des rejets « Too many emails per second »."
  rouge ""
  rouge "   Puis : cd ${APP_DIR} && php artisan config:clear"
fi

# ---- Vérifications ----------------------------------------------------------

echo
info "── Vérifications ──"

sudo -u "${APP_USER}" bash -c "cd ${APP_DIR} && ${PHP_BIN} artisan schedule:list" >/dev/null 2>&1 \
  && vert "✓ L'ordonnanceur répond (schedule:list)" \
  || rouge "✗ schedule:list échoue — l'ordonnanceur ne fonctionnera pas. Vérifiez Console/Kernel.php"

systemctl is-active --quiet "${SERVICE_NAME}" \
  && vert "✓ Worker en cours d'exécution" \
  || rouge "✗ Worker arrêté — voir : journalctl -u ${SERVICE_NAME} -n 50"

echo
info "Commandes utiles :"
echo "  systemctl status ${SERVICE_NAME}          état du worker"
echo "  journalctl -u ${SERVICE_NAME} -f          journal du worker en direct"
echo "  tail -f ${LOG_DIR}/scheduler.log          journal de l'ordonnanceur"
echo "  crontab -u ${APP_USER} -l                 entrées cron"
echo "  cd ${APP_DIR} && php artisan queue:failed  envois abandonnés"
