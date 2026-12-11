<?php
/**
 * Comptes autorisés à se connecter à /admin.
 * Aucun mot de passe ici : chacun choisit le sien via un lien à usage unique envoyé à son adresse
 * (page /login, « Première connexion ou mot de passe oublié »). Les mots de passe sont stockés
 * chiffrés (hachés) dans le dossier de données, hors du dépôt.
 * Pour ajouter ou retirer un accès : modifier cette liste puis déployer.
 */
declare(strict_types=1);

return [
    'olivier' => ['nom' => 'Olivier', 'email' => 'olivierleplombier.contact@gmail.com'],
    'charles' => ['nom' => 'Charles', 'email' => 'cetestudio.pro@gmail.com'],
];
