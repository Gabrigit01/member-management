PROJET DE PROGRAMMATION WEB Francisco-M. \ Mr SUZON

Filière : Licence SIL3 (Reprise)

Titre : Application web de gestion des membres

1. DESCRIPTION

Cette application permet d'inscrire de nouveaux membres, d'authentifier les utilisateurs, de consulter la liste des membres ainsi que de modifier et supprimer leurs informations.

2. TECHNOLOGIES UTILISÉES

- PHP
- HTML5
- CSS3
- MySQL Server
- PDO

Aucun framework ni CMS n'a été utilisé.

3. INSTALLATION

- Installer PHP et MySQL Server.
- Activer les extensions PDO MySQL et mbstring dans PHP.
- Exécuter le fichier database.sql dans MySQL.
- Créer un utilisateur MySQL disposant des permissions nécessaires sur project_db.
- Configurer les identifiants MySQL dans connexion.php.

4. EXÉCUTION

Ouvrir un terminal dans le répertoire du projet.

Exécuter la commande :

php -S localhost:8000

Accéder à l'adresse :

http://localhost:8000

5. FONCTIONNALITÉS

- Inscription des membres
- Hachage des mots de passe
- Authentification
- Gestion des sessions
- Consultation des membres
- Modification des membres
- Suppression avec confirmation
- Déconnexion

6. SÉCURITÉ

L'application utilise des requêtes préparées, la validation des formulaires, des jetons CSRF, le hachage des mots de passe et la protection des pages par session.

L'application est conçue pour une démonstration académique locale.