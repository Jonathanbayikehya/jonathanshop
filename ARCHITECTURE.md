# Architecture — Jonathan Shop

## But

Application web Laravel à interface Blade, optimisée pour téléphone et installable en PWA. Elle gère une boutique d’accessoires téléphone et de sandales, avec caisse en francs congolais (CDF) et dollars américains (USD).

## Modules livrés

- **Catalogue et stock** : articles, attributs par famille, seuils bas, approvisionnement et historique des mouvements.
- **Point de vente** : recherche, panier, remise, monnaie à rendre, reçu, décrément de stock atomique.
- **Crédits clients** : identité client, acompte, solde en cours, règlements partiels et clôture du solde.
- **Caisse** : ouverture, fond séparé par devise, entrées, dépenses et clôture avec rapprochement physique.
- **Rapports** : activité du jour convertie en CDF au taux conservé par opération, meilleure vente et bénéfice estimé.
- **Comptes** : administrateur et vendeur, avec prix d’achat, paramètres et rapports de marge accessibles à l’administrateur uniquement.
- **PWA** : manifeste, Service Worker et mise en attente locale de ventes depuis l’écran POS chargé.
- **Identité visuelle** : logo source conservé dans `resources/images/`, versions optimisées et icônes dans `public/`.

## Structure

```text
app/Http/Controllers/       # Auth, tableau de bord, catalogue, POS, caisse, dépenses, comptes
app/Http/Middleware/        # Vérification des rôles
app/Models/                 # Eloquent, relations et accès aux paramètres
database/migrations/        # Schéma MySQL
database/seeders/           # Paramètres initiaux et compte administrateur
resources/views/            # Écrans Blade en français
public/                     # CSS, JS, reçu PWA et Service Worker
routes/web.php              # Parcours authentifiés et contraintes admin
```

Les contrôleurs coordonnent les actions web ; les écritures financières et de stock qui doivent rester cohérentes utilisent des transactions et verrouillent les lignes concernées. Les prix et quantités sont toujours relus depuis la base, même si l’écran POS a été chargé avant une coupure réseau.

## Données

Les tables principales sont `users`, `settings`, `products`, `stock_movements`, `cash_registers`, `cash_movements`, `sales`, `sale_items`, `debt_payments` et `expenses`. Les articles vendus conservent le nom et le coût d’achat au moment de la vente ; les ventes, paiements et dépenses conservent leur taux de change. Le journal `cash_movements` est la source du rapprochement de caisse.

## Sécurité et limites

Les formulaires sont protégés par le middleware CSRF Laravel. Les validations sont côté serveur et les écritures de stock et de commande sont transactionnelles. Les routes d’administration sont réservées au rôle `admin` ; un compte vendeur ne voit pas le prix d’achat ni la marge.

Le mode hors-ligne met en cache le catalogue consulté récemment et enregistre les ventes en attente dans IndexedDB, y compris si l’application est rouverte sans réseau. À la reconnexion, l’utilisateur doit être connecté pour synchroniser. Le serveur revérifie prix et stock, et une opération déjà reçue est dédupliquée par UUID. Une vente non synchronisée n’est pas une preuve comptable ; l’état du serveur reste la référence.
