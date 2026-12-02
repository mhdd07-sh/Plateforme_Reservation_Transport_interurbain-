# Réserv'Transport

Plateforme web de réservation de transport interurbain au Sénégal (Tata, minibus, cars).
Projet du module « Introduction aux concepts du Génie Logiciel », Polytech Diamniadio (UAM).

## Fonctionnalités

- **Voyageur** : recherche de trajets, plan des sièges, réservation avec retenue de 10 minutes,
  paiement (simulé), e-billet avec QR code, annulation avec remboursement, historique.
- **Transporteur** (particulier ou compagnie) : véhicules, trajets, publication, suivi du remplissage
  et des passagers, annulation de trajet avec remboursement automatique.
- **Administrateur** : validation des transporteurs, utilisateurs, supervision des trajets, journal des actions.
- E-mails : vérification d'adresse, mot de passe oublié, billet confirmé, annulation, statut du compte.

## Technologies

Laravel, Blade, Tailwind CSS, Alpine.js, MySQL, Vite.

## Installation

Prérequis : PHP 8.2+, Composer, Node.js (LTS), MySQL.

```bash
git clone <https://github.com/mhdd07-sh/Plateforme_Reservation_Transport_interurbain-.git>
cd plateforme-transport
composer install
cp .env.example .env
php artisan key:generate
```

Crée la base `transport_db` (utf8mb4), renseigne `DB_*` dans `.env`, puis :

```bash
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Pour développer : `npm run dev` à la place de `npm run build`.

## Comptes de démonstration (mot de passe : `password`)

| Rôle                    | E-mail                                                                       |
| ----------------------- | ---------------------------------------------------------------------------- |
| Administrateur          | admin@transport.test                                                         |
| Transporteur validé     | transporteur1@transport.test, transporteur2@transport.test                   |
| Transporteur en attente | transporteur3@transport.test                                                 |
| Voyageur                | voyageur1@transport.test, voyageur2@transport.test, voyageur3@transport.test |

## Paiement simulé

Code de confirmation : `123456`. Un numéro de téléphone se terminant par `00` simule un solde insuffisant.

## E-mails en développement

Avec `MAIL_MAILER=log`, les e-mails sont écrits dans `storage/logs/laravel.log`.
`php artisan mail:lien` affiche le dernier lien (vérification, mot de passe oublié).
Aperçus : `/apercu-mail/verification`, `/billet`, `/annulation`, `/compte-valide` (en local).

## Tests

```bash
php artisan test
```
