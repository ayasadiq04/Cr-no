# WebCraft Studio — Application de prise de rendez-vous

Application web Laravel de gestion de rendez-vous pour un professionnel indépendant
(coiffeur, médecin, garagiste, ou autre praticien).

Elle permet aux visiteurs de créer un compte, aux clients de consulter et réserver
des créneaux, et à l'administrateur de gérer son planning. La priorité du projet est
la **fiabilité** : l'application ne plante pas et ne double jamais un créneau.

---

## Fonctionnalités

### Côté visiteur / client

- Inscription et connexion / déconnexion.
- Consultation de la liste des créneaux disponibles (date, heure, durée).
- Réservation d'un créneau libre.
- Consultation de « Mes rendez-vous ».
- Annulation de ses propres rendez-vous.
- Empêchement des double réservations et des chevauchements.
- Créneaux passés non réservables.
- Un créneau annulé redevient disponible.

### Côté administrateur

- Tableau de bord avec statistiques (créneaux, disponibles, rendez-vous par statut).
- CRUD complet des créneaux (créer, modifier, supprimer).
- Liste de tous les rendez-vous (client, date, heure, statut).
- Suppression d'un créneau impossible s'il est lié à des rendez-vous.

### Sécurité / intégrité

- Deux rôles : `client` et `admin` (champ `role`).
- Middleware `IsAdmin` protégeant toutes les routes d'administration (403 côté serveur).
- Politique d'autorisation pour l'annulation (un client ne peut annuler que ses propres rendez-vous).
- Form Requests pour la validation.
- Verrou pessimiste (`lockForUpdate`) + transaction pour empêcher les doubles réservations simultanées.

---

## Technologies

- Laravel 13 (PHP 8.3)
- PHP
- MySQL (production) / SQLite en mémoire (tests)
- Blade
- Eloquent ORM
- Laravel Middleware
- Form Requests
- Laravel Policies
- PHPUnit
- Laravel Factories & Seeders
- Tailwind CSS (via Vite)

---

## Installation

Prérequis : PHP ≥ 8.3, Composer, Node.js/NPM.

```bash
# 1. Installer les dépendances PHP
composer install

# 2. Copier le fichier d'environnement et générer la clé
cp .env.example .env
php artisan key:generate

# 3. Configurer la base de données dans .env
#    Par défaut SQLite est utilisé (DB_CONNECTION=sqlite, fichier database/database.sqlite).
#    Pour MySQL :
#      DB_CONNECTION=mysql
#      DB_HOST=127.0.0.1
#      DB_PORT=3306
#      DB_DATABASE=creno
#      DB_USERNAME=root
#      DB_PASSWORD=

# 4. Créer le fichier SQLite (si vous utilisez SQLite)
#    New-Item database/database.sqlite   (Windows)
#    touch database/database.sqlite      (Linux/macOS)

# 5. Lancer les migrations et les seeders
php artisan migrate --seed

# 6. Installer et compiler les assets front
npm install
npm run build
```

> **Note** : si `npm install` / `npm run build` ne sont pas nécessaires dans votre
> environnement (assets déjà compilés dans `public/build`), vous pouvez les ignorer.
> L'application fonctionne même sans le manifest Vite (le layout gère l'absence de
> manifest), mais les styles Tailwind ne seront alors pas chargés. Pour un rendu
> complet, exécutez `npm install && npm run build`.

---

## Lancement

```bash
php artisan serve
```

Puis ouvrez `http://localhost:8000`.

---

## Tests

La configuration de test utilise **SQLite en mémoire** (voir `phpunit.xml` :
`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`), ce qui garantit une base de données
isolée à chaque exécution.

```bash
# Lancer tous les tests
php artisan test

# Éventuellement, avec la couverture de code (nécessite Xdebug/PCOV configuré)
php artisan test --coverage
```

---

## Comptes de démonstration

Le `DatabaseSeeder` crée les comptes suivants (mot de passe identique : `password`) :

| Rôle | Email | Mot de passe |
|------|-------|--------------|
| Administrateur | `admin@webcraft.test` | `password` |
| Clients | 5 clients générés aléatoirement | `password` |

Le seeder crée également : des créneaux futurs, quelques créneaux passés, et plusieurs
rendez-vous (en attente, confirmés, annulés).

---

## Architecture

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/          # Contrôleurs admin (dashboard, créneaux, rendez-vous)
│   │   ├── Auth/           # AuthController (register, login, logout)
│   │   ├── ClientController.php
│   │   ├── CreneauController.php
│   │   └── RendezVousController.php
│   ├── Middleware/         # IsAdmin
│   └── Requests/           # StoreCreneauRequest, UpdateCreneauRequest, StoreRendezVousRequest
├── Models/                 # User, Creneau, RendezVous
├── Policies/               # RendezVousPolicy
└── Providers/

database/
├── factories/              # UserFactory, CreneauFactory, RendezVousFactory
├── migrations/             # users (+role), creneaux, rendez_vous
└── seeders/                # DatabaseSeeder

resources/views/
├── layouts/                # Layout principal
├── auth/                   # login, register
├── creneaux/               # liste et détail des créneaux
├── rendez-vous/            # mes rendez-vous
├── client/                 # espace client
└── admin/                  # dashboard, gestion des créneaux, liste des rendez-vous

routes/
└── web.php

tests/
├── Feature/                # Tests des parcours et des règles métier
└── Unit/                   # Tests des modèles
```

---

## Règles métier

1. **Authentification requise** pour réserver un rendez-vous.
2. **Deux rôles** : `client` (défaut) et `admin` (champ `role`).
3. **Seul l'admin** peut créer, modifier, supprimer des créneaux (middleware `IsAdmin`).
4. Un créneau possède : date, heure de début, durée fixe.
5. **Un même créneau ne peut jamais être réservé par deux clients** (vérifié applicativement + verrou pessimiste en transaction).
6. **Pas de chevauchement** : un client ne peut pas avoir deux rendez-vous qui se chevauchent.
7. Statut d'un rendez-vous : `en_attente`, `confirme`, `annule` (constantes sur le modèle).
8. **Un client ne peut annuler que ses propres rendez-vous** (Policy).
9. **Un créneau passé n'est plus réservable** (comparaison date + heure + instant courant).
10. **Un créneau annulé redevient disponible**.

---

## Choix techniques importants

### Prévention des doubles réservations

La réservation s'effectue dans une **transaction** avec un **verrou pessimiste**
(`lockForUpdate`) sur la ligne du créneau. Cela garantit que deux requêtes simultanées
(ou un double clic) ne peuvent pas créer deux rendez-vous sur le même créneau :
la première « verrouille » le créneau, la seconde constate qu'il n'est plus disponible
et est refusée. La règle est en outre vérifiée au niveau applicatif (Form Request)
et rendue visible côté interface (les créneaux réservés ne sont pas affichés comme disponibles).

### Gestion du chevauchement

Le chevauchement est calculé sur les intervalles `[début, fin[` de chaque créneau :
deux intervalles se chevauchent si `début1 < fin2` **et** `début2 < fin1`.

**Règle de frontière** : deux créneaux **contigus** (fin du premier = début du second,
ex. `10:00→11:00` et `11:00→12:00`) **ne sont pas** considérés comme chevauchants.
Cette logique est centralisée dans `Creneau::intervallesChevauchent()` et `Creneau::chevauche()`,
testée exhaustivement.

### Autorisation

L'annulation passe par une **Policy** (`RendezVousPolicy::cancel`). Un client ne peut
annuler que ses rendez-vous ; tenter d'annuler celui d'un autre client renvoie une
réponse **403**. L'accès aux routes d'administration est bloqué par le middleware
`IsAdmin` (403 si non-admin) — jamais uniquement par le masquage de boutons en Blade.

### SQLite en mémoire pour les tests

`phpunit.xml` force `DB_CONNECTION=sqlite` et `DB_DATABASE=:memory:`. Chaque test
utilise `RefreshDatabase`, garantissant une base isolée, vide et migrée à chaque
exécution.

---

## Ce qui est couvert par les tests

- **Unit (modèles)** : créneau futur/passé, disponibilité, réservation, chevauchement
  (complet avant, complet après, début pendant, fin pendant, même début, même fin,
  identique, frontière exacte, 1 minute de chevauchement), créneau à l'heure exacte,
  scope `disponibles`/`passes`, créneau annulé de nouveau disponible. Statuts des
  rendez-vous et relations.
- **Feature (règles de réservation)** : double réservation, chevauchement, créneaux
  contigus, créneau passé, créneau qui commence maintenant, créneau inexistant,
  double clic, non-authentifié.
- **Feature (autorisation)** : annulation propriétaire, annulation d'un autre client
  (403), admin vs client vs visiteur sur les routes admin, CRUD admin, client ne peut
  pas créer/modifier/supprimer, suppression protégée d'un créneau lié.
- **Feature (formulaires)** : date/heure/durée obligatoires et valides, créneau passé,
  chevauchement à la création/modification, réservation sans `creneau_id`.
- **Feature (auth)** : inscription, connexion, déconnexion, redirections client/admin,
  mauvais identifiants.
- **Feature (routes/contrôleurs)** : liste des créneaux, pages protégées, dashboard
  admin, message « aucun créneau disponible ».
- **Cas limites** : frontière, chevauchement de 1 minute, rendez-vous annulé ignoré,
  rendez-vous confirmé bloquant, Policy, accès croisés, créneaux passés exclus.

---

## Vérification finale

```bash
php artisan migrate --seed
php artisan test
php artisan route:list
php artisan about
```
