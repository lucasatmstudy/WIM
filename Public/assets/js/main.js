// main.js est chargé sur TOUTES les pages.
// Chaque bloc vérifie donc que ses éléments existent sur la page avant de les utiliser :
// sinon document.querySelector() renvoie null, et une erreur arrêterait tout le reste du script.

// SCROLL
    // box-shadow du header
const navBar = document.querySelector('header');
if (navBar) {
    window.addEventListener('scroll', () => {
        if (window.scrollY > 0) {
            navBar.classList.add('scrolled');
        } else {
            navBar.classList.remove('scrolled');
        }
    });
}

    // bouton haut de page (uniquement sur l'accueil)
const leBtn = document.querySelector('.btnUp');
if (leBtn) {
    window.addEventListener('scroll', () => {
        if (window.scrollY > 0) {
            leBtn.classList.add('visible');
        } else {
            leBtn.classList.remove('visible');
        }
    });

    leBtn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

// MENU BURGER
const burger = document.querySelector('#logoBurger');
const navBurger = document.querySelector('.navigationBurger');
const fermer = document.querySelector('#elFermer');
const btnBurger = document.querySelector('.navBarBurger');

// Ouvre ou ferme le menu, et indique son état aux lecteurs d'écran (aria-expanded)
function switchBurger(ouvert) {
    navBurger.classList.toggle('ouvert', ouvert);
    if (btnBurger) {
        btnBurger.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
    }
}

if (burger && navBurger && fermer) {
    burger.addEventListener('click', () => switchBurger(true));
    fermer.addEventListener('click', () => switchBurger(false));

    // Fermeture au clic en dehors du menu
    document.addEventListener('click', (leClick) => {
        if (!burger.contains(leClick.target) && !navBurger.contains(leClick.target)) {
            switchBurger(false);
        }
    });

    // Fermeture avec la touche Échap
    document.addEventListener('keydown', (EscKey) => {
        if (EscKey.key === 'Escape') {
            switchBurger(false);
        }
    });
}

// CAROUSEL A LA UNE (uniquement sur l'accueil)
// Les infos de l'utilisateur affiché (pseudo, avatar, titre) seront fournies plus tard par PHP.
const laPisteUne = document.querySelector('.carouselPisteUne');
const lesSlideUne = document.querySelectorAll('.carouselSlideUne');
const btnGaucheUne = document.querySelector('.boutonGaucheUne');
const btnDroitUne = document.querySelector('.boutonDroitUne');
const lesPointsUne = document.querySelectorAll('.point');

let indexActuelUne = 0;
const totalSlideUne = lesSlideUne.length;

function rotationPhotoUne(indexSlide) {
    laPisteUne.style.transform = `translateX(-${indexSlide * 100}%)`;
    lesPointsUne.forEach((quelPoint, quelIndex) => {
        if (quelIndex === indexSlide) {
            quelPoint.classList.add('actif');
        } else {
            quelPoint.classList.remove('actif');
        }
    });
    indexActuelUne = indexSlide;
}

if (laPisteUne && btnGaucheUne && btnDroitUne && totalSlideUne > 0) {
    rotationPhotoUne(indexActuelUne);

    btnDroitUne.addEventListener('click', () => {
        rotationPhotoUne((indexActuelUne + 1) % totalSlideUne);
    });

    btnGaucheUne.addEventListener('click', () => {
        rotationPhotoUne((indexActuelUne - 1 + totalSlideUne) % totalSlideUne);
    });

    lesPointsUne.forEach((quelPoint, indexPoint) => {
        quelPoint.addEventListener('click', () => rotationPhotoUne(indexPoint));
    });
}

// CAROUSEL AMIS (uniquement sur l'accueil, utilisateur connecté)
const laPisteAmis = document.querySelector('.carouselPisteAmis');
const lesSlideAmis = document.querySelectorAll('.carouselSlideAmis');
const btnGaucheAmis = document.querySelector('.boutonGaucheAmis');
const btnDroitAmis = document.querySelector('.boutonDroitAmis');

let indexActuelAmis = 0;
const totalSlideAmis = lesSlideAmis.length;

function rotationPhotoAmis(indexSlide) {
    laPisteAmis.style.transform = `translateX(-${indexSlide * 100}%)`;
    indexActuelAmis = indexSlide;
}

if (laPisteAmis && btnGaucheAmis && btnDroitAmis && totalSlideAmis > 0) {
    btnDroitAmis.addEventListener('click', () => {
        rotationPhotoAmis((indexActuelAmis + 1) % totalSlideAmis);
    });

    btnGaucheAmis.addEventListener('click', () => {
        rotationPhotoAmis((indexActuelAmis - 1 + totalSlideAmis) % totalSlideAmis);
    });
}

// CAROUSEL COMMUNAUTE (uniquement sur l'accueil)
const laPisteCommu = document.querySelector('.carouselPisteCommu');
const lesSlideCommu = document.querySelectorAll('.carouselSlideCommu');
const btnGaucheCommu = document.querySelector('.boutonGaucheCommu');
const btnDroitCommu = document.querySelector('.boutonDroitCommu');

let indexActuelCommu = 0;
const totalSlideCommu = lesSlideCommu.length;

function rotationPhotoCommu(indexSlide) {
    laPisteCommu.style.transform = `translateX(-${indexSlide * 100}%)`;
    indexActuelCommu = indexSlide;
}

if (laPisteCommu && btnGaucheCommu && btnDroitCommu && totalSlideCommu > 0) {
    btnDroitCommu.addEventListener('click', () => {
        rotationPhotoCommu((indexActuelCommu + 1) % totalSlideCommu);
    });

    btnGaucheCommu.addEventListener('click', () => {
        rotationPhotoCommu((indexActuelCommu - 1 + totalSlideCommu) % totalSlideCommu);
    });
}

// RESPONSIVE : titres raccourcis sur petit écran
const articleAmis = document.querySelector('.amisAlbumsTitre h2');
const articleCommu = document.querySelector('.commuAlbumsTitre h2');

function adapterTitres() {
    if (window.innerWidth <= 769) {
        articleAmis.innerText = 'Albums amis';
        articleCommu.innerText = 'Albums publics';
    } else {
        articleAmis.innerText = 'Les albums de mes amis';
        articleCommu.innerText = 'Inspiré par la communauté';
    }
}

if (articleAmis && articleCommu) {
    adapterTitres();                                   // au chargement de la page
    window.addEventListener('resize', adapterTitres);  // à chaque redimensionnement
}
