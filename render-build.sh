#!/usr/bin/env bash
# Script de build pour Render.com
# Exécuté automatiquement à chaque déploiement

echo "🚀 Campus Crush - Build en cours..."

# Installer les dépendances PHP
composer install --no-dev --optimize-autoloader

# Compiler les assets Vite utilises par @vite().
# public/build est ignore par Git, donc Render doit le recreer au deploy.
#
# ATTENTION - ce bloc n'est plus optionnel. Depuis la sortie des CDN, TOUTES les
# pages passent par @vite() : sans manifeste, chaque page renvoie une 500
# ("Unable to locate file in Vite manifest") au lieu de degrader gentiment.
# On echoue donc le build ici, ou le probleme est visible dans les logs de
# deploiement, plutot qu'en production devant les utilisateurs.
if ! command -v npm >/dev/null 2>&1; then
    echo "ERREUR: npm introuvable. Le build front est obligatoire depuis la sortie des CDN."
    exit 1
fi

npm ci --no-audit --no-fund || npm install
npm run build

if [ ! -f public/build/manifest.json ]; then
    echo "ERREUR: public/build/manifest.json absent apres 'npm run build'."
    exit 1
fi
echo "Assets Vite compiles."

# Générer la clé si elle n'existe pas
if [ -z "$APP_KEY" ]; then
    php artisan key:generate --force
fi

# NE PAS cacher la config ici : les variables d'environnement Render
# (OPENAI_API_KEY, etc.) ne sont disponibles qu'au runtime, pas au build.
# Le config:cache est fait dans la startCommand (render.yaml).
# Supprimer les caches existants pour éviter les problèmes de route 404
php artisan cache:clear
php artisan route:clear
php artisan view:cache

# Lancer les migrations et les seeds structurels uniquement.
# Ne pas appeler DatabaseSeeder en production: il cree des profils fictifs.
php artisan migrate --force
php artisan db:seed --class=UniversitySeeder --force
php artisan db:seed --class=AdminSeeder --force

# Créer le lien symbolique pour le storage
php artisan storage:link 2>/dev/null || true

echo "✅ Build terminé !"
