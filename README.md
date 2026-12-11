# Réparali — SAE EPA — V7.0.4

Application de carnet d'entretien automobile, API et sites web du projet universitaire.

## Organisation
- `mobile/` : React Native / Expo SDK 58, écrans, ressources graphiques et tests.
- `backend/` : Laravel / PHP 8.4, API, MariaDB, sites Blade, administration et espace garage Filament.
- `documentation/` : guide de prise en main.

## Prise en main (environnement de développement séparé)

Installer PHP 8.4 avec les extensions requises par Composer, Composer, MariaDB et Node.js 24.
Ne jamais utiliser les identifiants ni la base de production pour les tests.

### Backend
```sh
cd backend
cp .env.example .env
composer install
php8.4 artisan key:generate
# Créer une base MariaDB de développement vide, puis configurer DB_* dans .env.
php8.4 artisan migrate
php8.4 artisan serve --host=127.0.0.1 --port=8000
```
Le fichier exemple n'est pas une configuration complète de production. Les services de messagerie, les comptes de test, les droits et les paramètres juridiques doivent être configurés pour les fonctionnalités concernées. Les seeders du serveur ne sont pas exportés afin d'éviter de publier des comptes ou données réelles.

### Mobile
```sh
cd mobile
cp .env.example .env
# Renseigner EXPO_PUBLIC_API_URL avec l'adresse joignable de votre serveur de test.
npm ci
npm test
npx expo-doctor
npx expo start
```
Pour compiler une APK via EAS, utiliser un compte autorisé sur le projet Expo et configurer son environnement de build séparément. Les valeurs d'environnement EAS existantes ont été retirées de cette exportation. Les fonctions natives peuvent nécessiter une compilation adaptée.

## Google Maps
La clé `GOOGLE_PLACES_API_KEY` reste exclusivement dans le `.env` Laravel. Aucun secret n'est requis pour consulter le code. La recherche Google Maps est désactivée par défaut dans la configuration exemple. La clé Demo utilisée pendant les tests est réservée au prototype privé, sous réserve des limites Google. Les commentaires complets restent consultables sur Google Maps.

## Sécurité
Ne pas commiter les fichiers .env, données clients, justificatifs, journaux, clés de signature, sauvegardes ni APK. Vérifier les sources et les droits des ressources avant publication. Le filtre automatique n'est pas une garantie d'absence de secrets. L'environnement local sans CAPTCHA ne doit pas être exposé à Internet.
