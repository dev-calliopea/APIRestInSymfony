# Groupe de bizzar_c 1034166

Récupérer le projet en local : 
$ cd <Etape_n°>/quest_web_php
$ composer install 

$ symfony server:start
! Installer Symfony CLI : 
$ wget https://get.symfony.com/cli/installer -O - | bash

$ php bin/console doctrine:migrations:migrate


I. Configuration de la DB en local 
    1. Installer MariaDB sur votre machine (locale ou vm): 
$ sudo apt install mariadb-server
$ sudo mysql_secure_installation

    2. Connexion à MariaDB : 
$ sudo mariadb -u root -p
$ exit;

    3. Créer un utilisateur sur MariaDB : 
$ CREATE USER 'application'@'localhost' IDENTIFIED BY 'password';

    4. Créer la base de données : 
$ CREATE DATABASE quest_web;
$ SHOW DATABASES;

$ GRANT ALL PRIVILEGES ON quest_web.* TO 'application'@'localhost';
$ FLUSH PRIVILEGES;
$ USE quest_web;


    5. Créer la base de données de test et effectuer les migrations (pour créer les tables):
$ CREATE DATABASE quest_web_test;
$ GRANT ALL PRIVILEGES ON quest_web_test.* TO 'application'@'localhost';
$ symfony console doctrine:migrations:migrate -n --env=test
$ symfony console secrets:set AKISMET_KEY --env=test


II. Commandes utiles 

Base de données : 
$ php bin/console make:entity
$ php bin/console make:migration
$ php bin/console doctrine:migrations:migrate  
!important Don’t forget to execute migration before making another 

Fixtures: 
$ composer require --dev doctrine/doctrine-fixtures-bundle
$ php bin/console doctrine:fixtures:load --append 

Debug : 
php bin/console cache:clear
php bin/console debug:router
symfony server:log

Tests : 
$ php bin/phpunit > run application tests











