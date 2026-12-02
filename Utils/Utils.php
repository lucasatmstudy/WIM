<?php
namespace Utils;

use PDO;
require_once __DIR__ . '/../env.php';

class Utils {
    public static function connect(): PDO {
        $dsn = 'mysql:host=' . BDD_HOST . ';dbname=' . BDD_NAME;
        return new PDO($dsn, BDD_USERNAME, BDD_PASSWORD, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
    }

    //Nettoyage à l'entrée : on retire les espaces autour.
    public static function clean(string $data): string {
        return trim($data);
    }

    //LISTE BLANCHE du pseudo : 3 à 20 lettres (accents compris), chiffres, tiret, point ou underscore
    public static function isValidPseudo(string $pseudo): bool {
        return preg_match('/^[\p{L}\d_.-]{3,20}$/u', $pseudo) === 1;
    }

    //Mot de passe : 8 caractères minimum, au moins une lettre et un chiffre
    public static function isValidPassword(string $password): bool {
        return strlen($password) >= 8
            && preg_match('/\p{L}/u', $password) === 1
            && preg_match('/\d/', $password) === 1;
    }

        //Renvoie le jeton CSRF de la session (il est créé la première fois)
    public static function csrfToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            //32 octets aléatoires et imprévisibles, convertis en 64 caractères hexadécimaux
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    //Vérifie que le jeton envoyé par le formulaire est identique à celui de la session
    public static function checkCsrf(): bool {
        $jetonRecu = $_POST['csrf_token'] ?? '';
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $jetonRecu);
    }
}
