#!/usr/bin/env bash
# ============================================================
# Installe le site dans Apache (Ubuntu / WSL)  →  http://localhost
#
#   cd ~/Cassin-SIO26-AP3-QCM-BAYRAM
#   sudo bash config/apache/installer.sh
#
# Autre port possible si le 80 est déjà pris :  sudo bash config/apache/installer.sh 8080
#
# Le script peut être relancé sans risque (après un déplacement du projet par exemple).
# ============================================================
set -euo pipefail

PORT="${1:-80}"
SITE=qcm
UTILISATEUR_WEB=www-data

if [[ $EUID -ne 0 ]]; then
    echo "Lancez ce script avec sudo : sudo bash config/apache/installer.sh" >&2
    exit 1
fi

RACINE="$(cd "$(dirname "$(readlink -f "$0")")/../.." && pwd)"
echo "Projet : $RACINE"

# 1. Apache et son module PHP doivent être installés
if ! command -v apache2ctl >/dev/null; then
    echo "Apache n'est pas installé : sudo apt install apache2 libapache2-mod-php php-mysql php-mbstring" >&2
    exit 1
fi
#    PHP peut être branché sur Apache de deux façons : le module php (libapache2-mod-php)
#    ou PHP-FPM (paquet phpX.Y-fpm + module proxy_fcgi). Les deux conviennent.
MODULES="$(apache2ctl -M 2>/dev/null || true)"
if grep -q php_module <<<"$MODULES"; then
    echo "PHP : module Apache (mod_php)"
elif FPM_CONF="$(ls /etc/apache2/conf-available/ 2>/dev/null | grep -E '^php[0-9.]+-fpm\.conf$' | sort -V | tail -1)" && [[ -n "$FPM_CONF" ]]; then
    FPM="${FPM_CONF%.conf}"                         # ex. php8.5-fpm
    a2enmod -q proxy_fcgi setenvif
    a2enconf -q "$FPM"
    service "$FPM" start >/dev/null 2>&1 || true
    echo "PHP : PHP-FPM ($FPM)"
else
    echo "PHP n'est pas branché sur Apache. Installez le module : sudo apt install libapache2-mod-php php-mysql php-mbstring" >&2
    echo "(vérification : sudo apache2ctl -M | grep -i php)" >&2
    exit 1
fi
if ! php -m | grep -qi pdo_mysql; then
    echo "L'extension PDO MySQL manque : sudo apt install php-mysql" >&2
    exit 1
fi

# 2. Port d'écoute
#    - port 80 (par défaut) : Apache l'écoute déjà ; le site QCM remplace la page par défaut d'Apache.
#      phpMyAdmin n'est pas touché (sa configuration est commune à tous les sites : http://localhost/phpmyadmin).
#    - autre port : on l'ajoute à /etc/apache2/ports.conf.
if [[ "$PORT" == "80" ]]; then
    if [[ -e /etc/apache2/sites-enabled/000-default.conf ]]; then
        a2dissite -q 000-default
        echo "Page par défaut d'Apache (000-default) désactivée : http://localhost affiche maintenant le site QCM"
    fi
    # Ancienne installation sur le port 8080 : on retire la ligne ajoutée à l'époque
    if grep -qx "Listen 8080" /etc/apache2/ports.conf; then
        sed -i '/^Listen 8080$/d' /etc/apache2/ports.conf
        echo "Ancien port 8080 retiré de /etc/apache2/ports.conf"
    fi
elif ! grep -qE "^\s*Listen\s+$PORT\b" /etc/apache2/ports.conf; then
    echo "Listen $PORT" >> /etc/apache2/ports.conf
    echo "Port $PORT ajouté à /etc/apache2/ports.conf"
fi

# 3. Hôte virtuel (DocumentRoot = public/) et réglages de sécurité
sed -e "s|__RACINE__|$RACINE|g" -e "s|__PORT__|$PORT|g" "$RACINE/config/apache/qcm.conf" > "/etc/apache2/sites-available/$SITE.conf"
#    (nom en « zz- » pour être lu APRÈS le security.conf d'Ubuntu, sinon ses réglages l'emporteraient)
cp "$RACINE/config/apache/securite.conf" /etc/apache2/conf-available/zz-qcm-securite.conf
a2ensite -q "$SITE"
a2enconf -q zz-qcm-securite

# 4. Droits : Apache (www-data) doit pouvoir lire le projet et écrire dans storage/ et uploads/
#    - traverser les dossiers parents (ex. /home/utilisateur), sans pouvoir les lister
dossier="$RACINE"
while [[ "$dossier" != "/" ]]; do
    if ! sudo -u "$UTILISATEUR_WEB" test -x "$dossier"; then
        chmod o+x "$dossier"
        echo "Accès en traversée donné à Apache sur $dossier"
    fi
    dossier="$(dirname "$dossier")"
done
#    - écriture dans les journaux, le cache et les fichiers déposés
for d in storage uploads; do
    chgrp -R "$UTILISATEUR_WEB" "$RACINE/$d"
    chmod -R g+rwX "$RACINE/$d"
    find "$RACINE/$d" -type d -exec chmod g+s {} +
done
#    - .env lisible par Apache, mais par personne d'autre
if [[ -f "$RACINE/.env" ]]; then
    chgrp "$UTILISATEUR_WEB" "$RACINE/.env"
    chmod 640 "$RACINE/.env"
else
    echo "ATTENTION : pas de fichier .env. Créez-le : cp env.example .env, puis renseignez DB_PASSWORD." >&2
fi

# 5. Vérification de la configuration, puis redémarrage d'Apache
apache2ctl configtest
service apache2 restart

echo
if [[ "$PORT" == "80" ]]; then URL="http://localhost"; else URL="http://localhost:$PORT"; fi
echo "Site installé : $URL"
echo "Journal des erreurs : sudo tail -f /var/log/apache2/$SITE-error.log"
