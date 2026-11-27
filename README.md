<<<<<<< HEAD
# Jonathan Shop

Application Laravel pour gérer le catalogue, les ventes, les crédits clients, la caisse et les dépenses de Jonathan Shop. Interface mobile en français, devises CDF/USD et socle PWA.

## Prérequis

- PHP 8.2 ou plus récent avec extensions PDO MySQL, OpenSSL, Mbstring, Tokenizer, XML et Ctype.
- Composer 2.
- MySQL 8 ou MariaDB récent.

## Installation locale

1. Installer les dépendances PHP : `composer install`.
2. Copier `.env.example` vers `.env`.
3. Créer la base MySQL `jonathan_shop` en `utf8mb4`.
4. Dans `.env`, régler `DB_USERNAME` et `DB_PASSWORD`, puis définir `OWNER_EMAIL` et un `OWNER_PASSWORD` privé d’au moins 10 caractères.
5. Générer la clé : `php artisan key:generate`.
6. Créer les tables et le compte administrateur : `php artisan migrate --seed`.
7. Démarrer le serveur : `php artisan serve`.

Connectez-vous ensuite avec l’email et le mot de passe définis dans `.env`. Depuis **Utilisateurs**, créez les comptes des vendeurs. N’utilisez pas un mot de passe partagé pour toute l’équipe.

Les styles et scripts de l’interface sont servis directement depuis `public/`; aucune compilation Node n’est requise. En production, servir l’application en HTTPS pour l’installation PWA et le Service Worker.

## Modules livrés

- Authentification avec rôles `admin` et `vendeur`, et restrictions d’accès financier.
- Catalogue, attributs d’articles, seuils d’alerte, approvisionnement et journal de stock.
- Point de vente, remise, calcul de monnaie, réduction de stock transactionnelle et reçu imprimable/partageable.
- Ventes à crédit et règlements partiels, y compris paiement dans l’autre devise au taux du jour.
- Ouverture et clôture de caisse, fonds séparés CDF/USD, dépenses et rapprochement.
- Journal horodaté des fonds initiaux, ventes encaissées, règlements de dettes, recettes externes et dépenses ; rapprochement basé sur ce journal.
- Tableau de bord, rapports filtrables par période et consolidés en CDF, et paramètres de change.
- Manifest PWA, catalogue local récent et écran de vente hors connexion qui met les opérations en attente dans IndexedDB.
- Logo fourni intégré à la connexion, la navigation, aux reçus, à l’écran hors ligne et aux icônes Android/iPhone.

## Limite du mode hors-ligne initial

Une vente mise en attente est revalidée par le serveur lors de la synchronisation (prix, compte et stock). Si le stock a changé entre-temps, le serveur conserve la vente en attente et affiche qu’elle doit être revue. Connectez-vous de nouveau après le retour du réseau ; le mode hors-ligne ne constitue pas une preuve comptable avant la synchronisation.

## Règles financières

- Le taux initial est de 2 350 CDF pour 1 USD ; chaque vente, dépense et règlement garde le taux utilisé.
- Les articles d’une même vente doivent être dans la devise choisie pour la vente.
- Les montants reçus supérieurs au net à payer produisent la monnaie à rendre ; seul le net entre dans la caisse.
- Le montant disponible pour une vente à crédit diminue le solde dû immédiatement.
- Les mouvements de stock et la vente sont écrits dans une même transaction.
=======
# jonathanshop
>>>>>>> 7cd7c95c2b752935c47d3c1e413e9afd6f52f722
