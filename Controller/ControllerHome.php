<?php

namespace Controller;

use Model\ModelAlbum;
use View\ViewHome;

class ControllerHome extends Controller {
    //ATTRIBUTS
    private ModelAlbum $model;
    private ViewHome $viewHome;

    //CONSTRUCTOR
    public function __construct(ModelAlbum $model, ViewHome $view) {
        parent::__construct($model, $view);
        $this->model = $model;
        $this->viewHome = $view;
    }

    //METHODS
    public function index(): void {
        if (($_SESSION['is_logged_in'] ?? false) === true) {
            $albums = $this->model->findByUser((int) $_SESSION['id_user'], 10);
            $this->viewHome->setAlbums($albums);
        }
    }
}