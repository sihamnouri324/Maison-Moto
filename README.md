# Vente de motos (PHP / MySQL)

Application PHP avec PDO, sessions, Bootstrap et base MariaDB/MySQL.

## Prérequis

- WAMP ou XAMPP avec PHP 8.1 ou plus récent, Apache et MySQL/MariaDB.
- PDO MySQL activé (activé par défaut dans XAMPP).
- Le port MySQL par défaut du projet est `3306` (port WAMP standard).

## Installation avec XAMPP

1. Placez le dossier du projet dans le répertoire web de votre serveur (par exemple `C:\wamp64\www\siham\projetsiham` pour WAMP ou `C:\xamppp\htdocs\siham\projetsiham` pour XAMPP).
2. Démarrez **Apache** et **MySQL/MariaDB** depuis WAMP ou XAMPP.
3. Ouvrez `http://localhost/phpmyadmin/` et connectez-vous au serveur MySQL local.
4. Dans phpMyAdmin, choisissez l’onglet **Importer**, sélectionnez `database.sql` dans le dossier du projet, puis cliquez sur **Importer**. Le script crée la base dédiée `ventevoiture_app`, ses tables et les données de démonstration. L’ancienne base `ventevoiture` n’est ni modifiée ni supprimée. Le script utilise `CREATE TABLE IF NOT EXISTS` et `INSERT IGNORE`; une réimportation ne supprime pas les commandes ni ne réécrit les données déjà présentes.
5. Le projet se connecte par défaut à MySQL sur le port `3306`. Si votre serveur utilise un autre port, définissez `DB_PORT` ou modifiez la valeur de `$port` dans `conn.php`.
6. Ouvrez `http://localhost/siham/projetsiham/` ou `http://localhost/siham/projetsiham/accueil.php`.
7. Pour une base déjà existante, exécutez `php scripts/migrate.php` depuis le dossier du projet.
8. Créez ou promouvez le Super Admin sans identifiant codé en dur :
   `php scripts/create_super_admin.php --email adresse@example.com --login superadmin --name "Super Admin" --password 'mot-de-passe-long-et-secret'`

Par défaut, PDO se connecte à `127.0.0.1:3306`, base `ventevoiture_app`, utilisateur `root`, sans mot de passe. Les valeurs peuvent être remplacées avec `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` et `DB_PASSWORD`.

## Comptes de démonstration

- Administrateur : identifiant `admin`, mot de passe `Admin123!`
- Client : identifiant `client`, mot de passe `Client123!`

Les mots de passe sont enregistrés sous forme de hachages. Changez les comptes de démonstration et les identifiants MySQL avant toute mise en ligne. L’inscription publique crée uniquement un compte client.

Les nouveaux comptes se créent avec le nom, l’adresse e-mail et le mot de passe ; la connexion se fait avec l’adresse e-mail. Les anciens comptes et comptes de démonstration peuvent toujours utiliser leur identifiant existant.

## Panier, commandes et paiement

Le panier est conservé dans la session. Le prix courant et la remise configurée pour chaque moto sont recalculés côté serveur, et le stock est revérifié au moment de la commande. La création de la commande, ses lignes, l’enregistrement du paiement à la livraison en attente et la décrémentation du stock sont effectuées dans une transaction avec verrouillage des motos et une clé d’idempotence. Le paiement en ligne n’est pas intégré : aucune commande n’est marquée « payée » automatiquement.

## Interface et fonctionnalités du catalogue

L'interface utilise `theme.css` pour les couleurs Burgundy/Rose/Crème, les styles partagés et les adaptations mobiles. Le catalogue permet de rechercher par modèle, description, marque ou catégorie, puis de filtrer par catégorie, marque, fourchette de prix et disponibilité, et de trier les résultats. Les détails d'une moto n'affichent que les informations présentes dans le catalogue.

Les clients peuvent modifier leur nom, leur adresse e-mail et leur mot de passe depuis leur compte. Les commandes affichent les états enregistrés par le système et peuvent être consultées par leur propriétaire.

## Fonctions nécessitant une configuration ou un développement complémentaire

- Par défaut, `PAYMENT_PROVIDER=simulation` active un simulateur local sécurisé sans débit réel. Il permet de tester les paiements acceptés, refusés et annulés. Il ne demande ni ne stocke aucune carte ni CVV. Pour Stripe, passez `PAYMENT_PROVIDER=stripe`, configurez `STRIPE_SECRET_KEY` et `STRIPE_WEBHOOK_SECRET`, puis exposez `stripe_webhook.php` publiquement. Un paiement réel n’est confirmé que par la vérification Stripe côté serveur ou par un webhook signé.
- La réinitialisation de mot de passe par e-mail nécessite un service d'envoi configuré ; aucun serveur SMTP ni fournisseur de courrier n'est défini.
- Les adresses de livraison/facturation, les étapes de suivi transporteur, et les horodatages d'expédition ne sont pas présents dans le modèle actuel. L'interface ne fabrique pas ces données.
- Les caractéristiques moto (cylindrée, puissance, année, etc.) n'étant pas stockées dans la base actuelle, elles ne sont pas inventées ni affichées comme des faits.
