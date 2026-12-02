<?php namespace View;

use Model\ModelAlbum;
use Utils\Utils;

class ViewCreate extends View {
    //ATTRIBUTS
    private string $message = "";
    private ?ModelAlbum $album = null;   // null = mode Créer, un objet = mode Modifier
    private array $albums = [];          // les albums de l'utilisateur (grille du bas)
    private array $photos = [];          // les photos de l'album en cours de modification

    //GETTER ET SETTER
    public function getMessage(): string {
        return $this->message;
    }

    public function setMessage(string $message): self {
        $this->message = $message;
        return $this;
    }

    public function getAlbum(): ?ModelAlbum {
        return $this->album;
    }

    public function setAlbum(?ModelAlbum $album): self {
        $this->album = $album;
        return $this;
    }

    public function getAlbums(): array {
        return $this->albums;
    }

    public function setAlbums(array $albums): self {
        $this->albums = $albums;
        return $this;
    }

    public function getPhotos(): array {
        return $this->photos;
    }

    public function setPhotos(array $photos): self {
        $this->photos = $photos;
        return $this;
    }

    //METHODS
    public function launchBuffer(): self {
        //Mode Modifier si le contrôleur a transmis un album, sinon mode Créer
        $modeModifier = $this->album !== null;
        $titre = $modeModifier ? $this->album->getTitle() : '';
        $acces = $modeModifier ? $this->album->getIdAccesType() : 1;
        $choixAcces = [1 => 'Privé', 2 => 'Amis', 3 => 'Public'];
        //Jeton CSRF, renvoyé par chaque formulaire qui modifie des données
        $jeton = htmlspecialchars(Utils::csrfToken(), ENT_QUOTES);

        ob_start();
?>
        <main>
            <nav class="navAriane" aria-label="fil d'ariane">
                <ol class="ariane">
                    <li><a href="<?= $_ENV['accueil'] ?>">Accueil</a></li>
                    <li><p>&nbsp;&#10095;&nbsp;</p></li>
                    <li><a id="pageActuelle" href="<?= $_ENV['creer'] ?>">Créer</a></li>
                </ol>
            </nav>

            <section class="titreAccueil">
                <h1>Mes albums</h1>
                <p>Créez un nouvel album, ou cliquez sur un de vos albums pour le modifier.</p>
            </section>

            <!-- FORMULAIRE CRÉER / MODIFIER -->
            <section class="creationAlbum">
                <div class="formulaireFond fond fondBlanc">
                    <h2><?= $modeModifier ? "Modifier l'album" : "Créer un album" ?></h2>
<?php if ($modeModifier): ?>
                    <a class="titreVoirPlus lienNouvelAlbum" href="<?= $_ENV['creer'] ?>">+ Créer un nouvel album</a>
<?php endif; ?>

                    <form class="formulaire" action="" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $jeton ?>">
                        <div class="champFormulaire">
                            <label class="labelFormulaire" for="titleAlbum">Titre</label>
                            <input class="elSaisie" id="titleAlbum" name="titleAlbum" type="text" placeholder="Votre titre ici" maxlength="50" required value="<?= htmlspecialchars($titre, ENT_QUOTES) ?>">
                        </div>
                        <div class="champFormulaire">
                            <label class="labelFormulaire" for="accesAlbum">Visibilité</label>
                            <select class="elSaisie" id="accesAlbum" name="accesAlbum">
<?php foreach ($choixAcces as $valeur => $libelle): ?>
                                <option value="<?= $valeur ?>"<?= $valeur === $acces ? ' selected' : '' ?>><?= $libelle ?></option>
<?php endforeach; ?>
                            </select>
                        </div>

<?php if ($modeModifier): ?>
                        <!-- PHOTOS DE L'ALBUM : chaque bouton ✕ envoie le formulaire "formSupprimerPhoto" (plus bas) -->
                        <div class="champFormulaire">
                            <p class="labelFormulaire">Photos (<?= count($this->photos) ?>/25)</p>
<?php if (empty($this->photos)): ?>
                            <p class="photosVide">Aucune photo dans cet album pour l'instant.</p>
<?php else: ?>
                            <div class="grillePhotos">
<?php foreach ($this->photos as $photo): ?>
                                <div class="tuilePhoto">
                                    <img src="<?= htmlspecialchars($photo['url_photo'], ENT_QUOTES) ?>" alt="Photo de l'album">
                                    <button class="btnSupprimerPhoto" type="submit" form="formSupprimerPhoto" name="idPhoto" value="<?= (int) $photo['id_photo'] ?>" aria-label="Supprimer cette photo" onclick="return confirm('Supprimer cette photo ?');">&#10005;</button>
                                </div>
<?php endforeach; ?>
                            </div>
<?php endif; ?>
                        </div>
<?php endif; ?>

                        <button class="btnFormulaire" type="submit"><?= $modeModifier ? 'Enregistrer' : "Créer l'album" ?></button>
                    </form>

<?php if ($modeModifier): ?>
                    <!-- Formulaire (vide) utilisé par les boutons ✕ des photos. Il est en dehors du formulaire principal : on ne peut pas imbriquer deux <form>. -->
                    <form id="formSupprimerPhoto" action="<?= $_ENV['supprimerPhoto'] ?>?id=<?= (int) $this->album->getId() ?>" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $jeton ?>">
                    </form>

                    <!-- Suppression de l'album : formulaire POST séparé (jamais un simple lien) -->
                    <form class="formulaire" action="<?= $_ENV['supprimer'] ?>" method="post" onsubmit="return confirm('Supprimer définitivement cet album ?');">
                        <input type="hidden" name="csrf_token" value="<?= $jeton ?>">
                        <input type="hidden" name="idAlbum" value="<?= (int) $this->album->getId() ?>">
                        <button class="btnSupprimer" type="submit">Supprimer l'album</button>
                    </form>
<?php endif; ?>

                    <p class="messageFormulaire"><?= htmlspecialchars($this->message, ENT_QUOTES) ?></p>
                </div>
            </section>

            <!-- GRILLE DES ALBUMS -->
            <section class="mesAlbums">
                <div class="fond fondBlanc">
                    <div class="titreSection">
                        <h2>Mes albums (<?= count($this->albums) ?>)</h2>
                    </div>
                    <div class="grilleAlbums">
<?php foreach ($this->albums as $albumLigne): ?>
<?php $estActif = $modeModifier && $this->album->getId() === (int) $albumLigne['id_album']; ?>
                        <a class="tuileAlbum<?= $estActif ? ' tuileActive' : '' ?>" href="<?= $_ENV['creer'] ?>?id=<?= (int) $albumLigne['id_album'] ?>">
<?php if (!empty($albumLigne['url_photo'])): ?>
                            <img src="<?= htmlspecialchars($albumLigne['url_photo'], ENT_QUOTES) ?>" alt="">
<?php else: ?>
                            <div class="imageVide" aria-hidden="true">Aucune photo</div>
<?php endif; ?>
                            <div class="textP"><p class="titreAlbum"><?= htmlspecialchars($albumLigne['title'], ENT_QUOTES) ?></p></div>
                        </a>
<?php endforeach; ?>
                    </div>
                </div>
            </section>
        </main>
<?php
        $this->setBuffer(ob_get_clean());
        return $this;
    }
}
