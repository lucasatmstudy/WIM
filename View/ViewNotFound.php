<?php namespace View;

//Page affichée pour une adresse inconnue, ou une page pas encore développée
class ViewNotFound extends View {
    //METHODS
    public function launchBuffer(): self {
        ob_start();
?>
        <main class="pageIntrouvable">
            <section class="titreAccueil">
                <img class="logoIntrouvable" src="/assets/pico-logo-wim/Logo.svg" alt="">
                <h1>Oups, cette page n'est pas encore là</h1>
                <p>La page que vous cherchez n'existe pas, ou elle est en cours de construction.</p>
                <p>L'équipe World Is Mine y travaille.</p>
                <span class="boutonAccueil">
                    <a href="<?= $_ENV['accueil'] ?>">Retour à l'accueil</a>
                </span>
            </section>
        </main>
<?php
        $this->setBuffer(ob_get_clean());
        return $this;
    }
}
