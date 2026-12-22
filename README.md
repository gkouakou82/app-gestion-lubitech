# IMPRODEV

Application de gestion commerciale en français, développée avec Laravel, Blade et Tailwind CSS. Les montants sont exprimés en FCFA.

## Fonctionnalités

- Tableau de bord : devis, montants acceptés, attente de réponse et solde des caisses.
- Gestion des clients et du catalogue produits/services.
- Création et suivi des devis, calcul des lignes, remise et TVA (18 % par défaut, modifiable par devis), PDF téléchargeable.
- Caisses multiples, entrées et sorties catégorisées, soldes calculés à partir de l’historique.
- Gestion des catégories de caisse, avec protection des catégories déjà utilisées.
- Transferts entre caisses et apports personnels, séparés des dépenses.
- Rapports filtrables par dates et caisse, graphique mensuel et export PDF.
- Connexion protégée; création de l’unique premier compte administrateur lors de la configuration initiale.
- Accès séparés par rôle entre les devis, la caisse et l’administration des comptes.
- Historique des créateurs de devis, opérations de caisse et approvisionnements.

## Utilisateurs et permissions

Seul l’administrateur peut ouvrir **Utilisateurs** et créer, modifier ou supprimer les comptes. Il peut attribuer l’un des rôles suivants :

| Rôle | Permissions |
| --- | --- |
| Administrateur | Accès complet et gestion des utilisateurs |
| Gestion des devis | Clients, produits et devis; aucun accès à la caisse |
| Gestion de la caisse | Caisses, transferts, rapports et encaissement des devis acceptés; aucun accès à la gestion des devis |
| Devis et caisse | Accès aux deux modules; aucun accès à la gestion des utilisateurs |

Un devis accepté peut être consulté par un utilisateur de caisse pour l’encaisser, mais seul un utilisateur ayant accès au module devis peut en modifier les informations. Les opérations enregistrent leur auteur; un compte ayant des opérations dans l’historique ne peut pas être supprimé, mais son rôle peut être modifié.

L’administrateur peut aussi réinitialiser le mot de passe d’un compte (5 caractères minimum) et le déconnecter de toutes ses sessions. Une réinitialisation de mot de passe invalide également ses sessions ouvertes. Les rôles ont des badges de couleur distincts dans la liste des comptes.

Après la configuration initiale, connectez-vous comme administrateur et ouvrez **Utilisateurs** pour créer les autres comptes.

## Prérequis

- PHP 8.3 ou ultérieur avec `pdo_mysql`, `mbstring`, `xml`, `curl` et `gd`.
- Composer 2.
- MySQL ou MariaDB.
- Node.js et npm.

## Installation

1. Créez une base MySQL et un compte dédié. Par exemple :

   ```sql
   CREATE DATABASE bd_improdev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Copiez `.env.example` vers `.env`, puis renseignez `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD`. Le nom de base initial est `bd_improdev`. Ne publiez jamais votre fichier `.env`.

3. Installez les dépendances et préparez l’application :

   ```bash
   composer install
   php artisan key:generate
   npm install
   npm run build
   php artisan migrate --seed
   ```

4. Lancez le serveur de développement :

   ```bash
   php artisan serve
   ```

5. Ouvrez <http://127.0.0.1:8000>. Au premier accès, créez le compte administrateur. Les caisses de départ et les catégories courantes sont créées par `php artisan db:seed`.

## Développement

Pour surveiller et reconstruire les assets pendant le développement :

```bash
npm run dev
```

Les tests automatisés utilisent SQLite en mémoire :

```bash
php artisan test
```
