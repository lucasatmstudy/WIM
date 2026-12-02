<?php namespace View;

use View\View;
use Utils\Utils;

class ViewConnect extends View {
    //ATTRIBUT
    private string $message = "";

    //GETTER ET SETTER
    public function setMessage(string $newMessage): self{
        $this->message = $newMessage;
        return $this;
    }

    //METHODS
    public function launchBuffer():self {
        //Jeton CSRF
        $jeton = htmlspecialchars(Utils::csrfToken(), ENT_QUOTES);
        ob_start();
?>
            <main>
                <nav class="navAriane" aria-label="fil d'ariane">
                    <ol class="ariane">
                        <li><a href="<?= $_ENV['accueil'] ?>">Accueil</a></li>
                        <li><p>&nbsp;&#10095;&nbsp;</p></li>
                        <li><a id="pageActuelle" href="<?= $_ENV['connexion'] ?>">Connexion</a></li>
                    </ol>
                </nav>
                <section class="titreConnexion">
                    <h1>Content de vous revoir</h1>
                    <p>Connectez-vous pour retrouver vos albums et ceux de vos amis.</p>
                    <!-- Message du serveur (erreur ou refus), affiché une seule fois et échappé -->
                    <p class="messageFormulaire" role="status"><?= htmlspecialchars($this->message, ENT_QUOTES) ?></p>
                </section>
                <section class="connexionInscription">
                    <div class="formulaireFond fond fondBlanc">
                        <!-- novalidate : les erreurs sont affichées par connexion.js, pas par les bulles du navigateur -->
                        <form id="formConnexion" class="formulaire" action="" method="post" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= $jeton ?>">
                            <div class="champFormulaire">
                                <label class="labelFormulaire" for="identifiantConnexion">E-mail</label>
                                <input class="elSaisie" id="identifiantConnexion" name="identifiantConnexion" type="email" autocomplete="email" placeholder="Saisissez votre email ici" aria-describedby="erreurIdentifiantConnexion">
                                <!-- aria-describedby relie le champ à ce message : le lecteur d'écran le lit avec le champ -->
                                <p class="messageErreur" id="erreurIdentifiantConnexion" aria-live="polite"></p>
                            </div>
                            <div class="champFormulaire">
                                <label class="labelFormulaire" for="passwordConnexion">Mot de passe</label>
                                <input class="elSaisie" id="passwordConnexion" name="mpasswordConnexion" type="password" autocomplete="current-password" placeholder="Saisissez votre mot de passe ici" aria-describedby="erreurPasswordConnexion">
                                <p class="messageErreur" id="erreurPasswordConnexion" aria-live="polite"></p>
                            </div>
                            <button class="btnFormulaire" type="submit">Se connecter</button>
                        </form>
                    </div>
                </section>
                <section>
                    <p>Pas encore de compte ? Créez-en un.</p>
                    <div class="formulaireFond fond fondBlanc">
                        <form id="formInscription" class="formulaire" action="" method="post" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= $jeton ?>">
                            <div class="champFormulaire">
                                <label class="labelFormulaire" for="emailInscription">E-mail</label>
                                <input class="elSaisie" id="emailInscription" name="emailInscription" type="email" autocomplete="email" maxlength="50" placeholder="Saisissez votre email ici" aria-describedby="erreurEmailInscription">
                                <p class="messageErreur" id="erreurEmailInscription" aria-live="polite"></p>
                            </div>
                            <div class="champFormulaire">
                                <label class="labelFormulaire" for="pseudoInscription">Pseudo</label>
                                <input class="elSaisie" id="pseudoInscription" name="pseudoInscription" type="text" autocomplete="username" maxlength="20" placeholder="Choisissez un pseudo ici" aria-describedby="erreurPseudoInscription">
                                <p class="messageErreur" id="erreurPseudoInscription" aria-live="polite"></p>
                            </div>
                            <div class="champFormulaire">
                                <label class="labelFormulaire" for="passwordInscription">Mot de passe</label>
                                <input class="elSaisie" id="passwordInscription" name="passwordInscription" type="password" autocomplete="new-password" placeholder="Saisissez votre mot de passe ici" aria-describedby="erreurPasswordInscription">
                                <p class="messageErreur" id="erreurPasswordInscription" aria-live="polite"></p>
                            </div>
                            <div class="champFormulaire">
                                <label class="labelFormulaire" for="confirmationPasswordInscription">Vérifiez votre mot de passe</label>
                                <input class="elSaisie" id="confirmationPasswordInscription" name="confirmationPasswordInscription" type="password" autocomplete="new-password" placeholder="Confirmez votre mot de passe ici" aria-describedby="erreurConfirmationPasswordInscription">
                                <p class="messageErreur" id="erreurConfirmationPasswordInscription" aria-live="polite"></p>
                            </div>
                            <button class="btnFormulaire" type="submit">S'inscrire</button>
                        </form>
                    </div>
                </section>
            </main>
<?php
        $this->setBuffer(ob_get_clean());
        return $this;
    }

}
