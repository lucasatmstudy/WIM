<?php
session_start();

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../routes.php';

use Utils\Utils;

use View\ViewConnect;
use View\ViewHome;
use View\ViewCreate;
use View\ViewNotFound;

use Controller\ControllerHome;
use Controller\ControllerUser;
use Controller\ControllerAlbum;

use Model\ModelUser;
use Model\ModelAlbum;

//On récupère le "path" de l'URL demandé par l'utilisateur
$url = parse_url($_SERVER['REQUEST_URI']);
$path = isset($url['path']) ? $url['path'] : '/';

switch ($path) {
    //Page d'accueil
    case '/':
    case $_ENV['accueil']:
        $controller = new ControllerHome(new ModelAlbum(Utils::connect()), new ViewHome("Accueil", "/assets/js/main.js"));
        $controller->index();
        $controller->render();
        break;

    //Page de connexion / inscription
    case $_ENV['connexion']:
        $controller = new ControllerUser(new ModelUser(Utils::connect()), new ViewConnect("Connexion", "/assets/js/connexion.js"));
        //Formulaire de connexion
        $controller->seConnecter();
        //Formulaire d'inscription
        $controller->registerUser();
        //Rendu de l'affichage
        $controller->render();
        break;
    
    case $_ENV['deconnexion']:
        $controller = new ControllerUser(new ModelUser(Utils::connect()), new ViewConnect("Connexion", "/assets/js/connexion.js"));
        $controller->seDeconnecter();
        break;

    case $_ENV['creer']:
        $controller = new ControllerAlbum(new ModelAlbum(Utils::connect()), new ViewCreate("Créer", "/assets/js/main.js"));
        $controller->createAlbum();
        $controller->render();
        break;

    case $_ENV['supprimer']:
        $controller = new ControllerAlbum(new ModelAlbum(Utils::connect()), new ViewCreate("Créer", "/assets/js/main.js"));
        $controller->deleteAlbum();
        break;
    
        //Retrait d'une photo d'un album (bouton ✕ de la page Modifier)
    case $_ENV['supprimerPhoto']:
        $controller = new ControllerAlbum(new ModelAlbum(Utils::connect()), new ViewCreate("Créer", "/assets/js/main.js"));
        $controller->deletePhoto();
        break;

    //Adresse inconnue ou page pas encore développée
    default:
        http_response_code(404);
        $view = new ViewNotFound("Page introuvable", "/assets/js/main.js");
        $view->displayAll();
}
