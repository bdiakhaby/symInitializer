-- Autorise l'utilisateur applicatif à gérer la base de test (créée par les tests).
GRANT ALL PRIVILEGES ON `app_test%`.* TO 'app'@'%';
FLUSH PRIVILEGES;
