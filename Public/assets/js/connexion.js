// connexion.js : validation des formulaires de connexion et d'inscription, côté navigateur.
// Cette validation sert seulement au CONFORT de l'utilisateur (message immédiat).
// Elle peut être contournée : la vraie vérification est refaite par PHP dans ControllerUser.
// Si tout est correct, le formulaire est envoyé normalement au serveur.

// RÈGLES : chaque règle reçoit le champ et renvoie le message d'erreur ('' si le champ est correct)
const reglesChamps = {
    identifiantConnexion: (champ) => {
        if (champ.value.trim() === '') return 'Saisissez votre adresse e-mail.';
        return '';
    },
    passwordConnexion: (champ) => {
        if (champ.value === '') return 'Saisissez votre mot de passe.';
        return '';
    },
    emailInscription: (champ) => {
        const email = champ.value.trim();
        if (email === '') return 'Saisissez votre adresse e-mail.';
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) return 'Saisissez une adresse e-mail valide, par exemple nom@exemple.fr.';
        return '';
    },
    pseudoInscription: (champ) => {
        const pseudo = champ.value.trim();
        if (pseudo === '') return 'Choisissez un pseudo.';
        if (!/^[\p{L}\d_.-]{3,20}$/u.test(pseudo)) return 'Le pseudo compte 3 à 20 caractères : lettres, chiffres, tiret, point ou underscore.';
        return '';
    },
    passwordInscription: (champ) => {
        const motDePasse = champ.value;
        if (motDePasse === '') return 'Choisissez un mot de passe.';
        if (motDePasse.length < 8) return 'Le mot de passe est trop court : 8 caractères minimum.';
        if (!/\p{L}/u.test(motDePasse) || !/\d/.test(motDePasse)) return 'Ajoutez au moins une lettre et un chiffre.';
        return '';
    },
    confirmationPasswordInscription: (champ) => {
        if (champ.value === '') return 'Confirmez votre mot de passe.';
        if (champ.value !== document.querySelector('#passwordInscription').value) return 'Les deux mots de passe ne sont pas identiques.';
        return '';
    }
};

// Affiche (ou efface) le message sous le champ, et l'indique aux lecteurs d'écran
function afficherErreur(champ, message) {
    const blocChamp = champ.closest('.champFormulaire');
    blocChamp.querySelector('.messageErreur').textContent = message;
    blocChamp.classList.toggle('invalide', message !== '');
    champ.setAttribute('aria-invalid', message !== '' ? 'true' : 'false');
}

function validerChamp(champ) {
    const regle = reglesChamps[champ.id];
    if (!regle) return true;

    const message = regle(champ);
    afficherErreur(champ, message);
    return message === '';
}

// Valide tous les champs et place le curseur sur le premier champ en erreur
function validerFormulaire(formulaire) {
    let premierInvalide = null;

    formulaire.querySelectorAll('input:not([type="hidden"])').forEach((champ) => {
        if (!validerChamp(champ) && premierInvalide === null) {
            premierInvalide = champ;
        }
    });

    if (premierInvalide !== null) {
        premierInvalide.focus();
    }
    return premierInvalide === null;
}

// On ne branche que les formulaires présents sur la page
document.querySelectorAll('#formConnexion, #formInscription').forEach((formulaire) => {
    // Vérifie un champ quand on le quitte (seulement s'il est rempli)
    formulaire.addEventListener('focusout', (leFocus) => {
        const champ = leFocus.target;
        if (champ.matches('input') && champ.value !== '') {
            validerChamp(champ);
        }
    });

    // Un champ déjà en erreur est revérifié à chaque saisie
    formulaire.addEventListener('input', (laSaisie) => {
        const champ = laSaisie.target;
        const blocChamp = champ.closest('.champFormulaire');
        if (blocChamp && blocChamp.classList.contains('invalide')) {
            validerChamp(champ);
        }

        // Si le mot de passe change, la confirmation doit être revérifiée
        if (champ.id === 'passwordInscription') {
            const confirmation = document.querySelector('#confirmationPasswordInscription');
            if (confirmation.value !== '') {
                validerChamp(confirmation);
            }
        }
    });

    // À l'envoi : on bloque seulement si un champ est faux. Sinon, PHP reçoit le formulaire.
    formulaire.addEventListener('submit', (leSubmit) => {
        if (!validerFormulaire(formulaire)) {
            leSubmit.preventDefault();
        }
    });
});
