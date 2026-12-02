<?php

namespace Controller;

use Model\ModelAlbum;
use View\ViewCreate;
use Utils\Utils;

class ControllerAlbum extends Controller {
    //ATTRIBUTS
    private ModelAlbum $modelAlbum;
    private ViewCreate $viewCreate;

    //CONSTRUCTOR
    public function __construct(ModelAlbum $modelAlbum, ViewCreate $viewCreate) {
        parent::__construct($modelAlbum, $viewCreate);
        $this->modelAlbum = $modelAlbum;
        $this->viewCreate = $viewCreate;
    }

    //METHODS
    //Redirige vers la connexion si l'utilisateur n'est pas connecté
    private function requireLogin(): void {
        if (($_SESSION['is_logged_in'] ?? false) !== true) {
            header('Location: ' . $_ENV['connexion']);
            exit;
        }
    }

    //Page "Créer / Modifier un album"
    public function createAlbum(): void {
        //1. Accès réservé aux utilisateurs connectés
        $this->requireLogin();

        //2. Message flash laissé par la requête précédente (ex : "Album créé.")
        if (isset($_SESSION['flash'])) {
            $this->viewCreate->setMessage($_SESSION['flash']);
            //unset supprime le message pour qu'il ne s'affiche qu'une fois
            unset($_SESSION['flash']);
        }

        //3. Mode Modifier : un id d'album est passé dans l'URL (ex : /WIM/creer?id=76)
        if (isset($_GET['id'])) {
            //findById ne renvoie l'album QUE s'il appartient à l'utilisateur connecté (IDOR)
            $album = $this->modelAlbum->findById((int) $_GET['id'], (int) $_SESSION['id_user']);

            if ($album === null) {
                $_SESSION['flash'] = "Album introuvable.";
                header('Location: ' . $_ENV['creer']);
                exit;
            }

            $this->viewCreate->setAlbum($album);
            //Les photos de cet album (le propriétaire vient d'être vérifié par findById)
            $this->viewCreate->setPhotos($this->modelAlbum->findPhotos($album->getId()));
        }

        //4. Le formulaire a été envoyé : on enregistre (création ou modification)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            //Protection CSRF : le formulaire doit renvoyer le jeton de la session
            if (!Utils::checkCsrf()) {
                $this->viewCreate->setMessage("Action refusée : la page a expiré, veuillez réessayer.");
            } else {
                $this->saveAlbum();
            }
        }

        //5. Liste des albums de l'utilisateur connecté (grille)
        $albums = $this->modelAlbum->findByUser((int) $_SESSION['id_user']);
        $this->viewCreate->setAlbums($albums);
    }

    //Valide le formulaire puis crée OU modifie l'album
    private function saveAlbum(): void {
        $title = trim($_POST['titleAlbum'] ?? '');
        $acces = (int) ($_POST['accesAlbum'] ?? 1);

        //VALIDATIONS : identiques pour la création et la modification
        if ($title === '') {
            $this->viewCreate->setMessage("Le titre est obligatoire.");
            return;
        }

        if (mb_strlen($title) > 50) {
            $this->viewCreate->setMessage("Le titre doit faire 50 caractères maximum.");
            return;
        }

        //LISTE BLANCHE : seulement des lettres (avec accents), des chiffres, des espaces
        //et la ponctuation courante. Tout le reste (< > " ; { } \ / ` …) est refusé.
        if (!preg_match("/^[\p{L}\p{M}\p{N} '’\-_,.!?&():#+]+$/u", $title)) {
            $this->viewCreate->setMessage("Le titre ne peut contenir que des lettres, des chiffres, des espaces et la ponctuation courante ( ' - _ , . ! ? & ( ) : # + ).");
            return;
        }

        if (!in_array($acces, [1, 2, 3], true)) {
            $this->viewCreate->setMessage("Visibilité invalide.");
            return;
        }

        //On remplit l'objet avec les valeurs du formulaire
        $this->modelAlbum
            ->setTitle($title)
            ->setIdAccesType($acces)
            ->setIdUser((int) $_SESSION['id_user']);

        //MODIFICATION : un album a été chargé par findById() (mode Modifier)
        if ($this->modelAlbum->getId() !== null) {
            if (!$this->modelAlbum->update()) {
                $this->viewCreate->setMessage("Une erreur est survenue, veuillez réessayer.");
                return;
            }

            $_SESSION['flash'] = "Album modifié.";
            header('Location: ' . $_ENV['creer'] . '?id=' . $this->modelAlbum->getId());
            exit;
        }

        //CRÉATION : aucun album chargé
        if ($this->modelAlbum->create() === null) {
            $this->viewCreate->setMessage("Une erreur est survenue, veuillez réessayer.");
            return;
        }

        $_SESSION['flash'] = "Album créé.";
        header('Location: ' . $_ENV['creer']);
        exit;
    }

    //Suppression d'un album (formulaire POST depuis la page Créer / Modifier)
    public function deleteAlbum(): void {
        $this->requireLogin();

        //On n'accepte que le POST : une suppression ne doit jamais se faire par un simple lien
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . $_ENV['creer']);
            exit;
        }


        //Protection CSRF : le formulaire doit renvoyer le jeton de la session
        if (!Utils::checkCsrf()) {
            $_SESSION['flash'] = "Action refusée : la page a expiré, veuillez réessayer.";
            header('Location: ' . $_ENV['creer']);
            exit;
        }

        $idAlbum = (int) ($_POST['idAlbum'] ?? 0);

        //delete() ne supprime l'album QUE s'il appartient à l'utilisateur connecté (IDOR)
        if ($this->modelAlbum->delete($idAlbum, (int) $_SESSION['id_user'])) {
            $_SESSION['flash'] = "Album supprimé.";
        } else {
            $_SESSION['flash'] = "Album introuvable.";
        }

        header('Location: ' . $_ENV['creer']);
        exit;
    }

    //Retire UNE photo d'un album (bouton ✕ sur la page Modifier)
    public function deletePhoto(): void {
        $this->requireLogin();

        //L'album est dans l'URL (/WIM/supprimer-photo?id=76), la photo dans le formulaire
        $idAlbum = (int) ($_GET['id'] ?? 0);
        $idPhoto = (int) ($_POST['idPhoto'] ?? 0);

        //On n'accepte que le POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . $_ENV['creer']);
            exit;
        }

        //Protection CSRF : le formulaire doit renvoyer le jeton de la session
        if (!Utils::checkCsrf()) {
            $_SESSION['flash'] = "Action refusée : la page a expiré, veuillez réessayer.";
            header('Location: ' . $_ENV['creer'] . '?id=' . $idAlbum);
            exit;
        }

        //deletePhoto() ne retire la photo QUE si l'album appartient à l'utilisateur connecté (IDOR)
        if ($this->modelAlbum->deletePhoto($idAlbum, $idPhoto, (int) $_SESSION['id_user'])) {
            $_SESSION['flash'] = "Photo supprimée.";
        } else {
            $_SESSION['flash'] = "Photo introuvable.";
        }

        //On revient sur l'album (PRG)
        header('Location: ' . $_ENV['creer'] . '?id=' . $idAlbum);
        exit;
    }
}
