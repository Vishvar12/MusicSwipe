<?php /** Mini-lecteur et lecteur plein écran communs (miniplayer.js). */ ?>
<div class="mini" data-mini data-beat hidden>
    <canvas class="mini__wave" data-wave aria-hidden="true"></canvas>
    <button class="mini__open" type="button" data-full-open aria-label="Ouvrir le lecteur plein écran">
        <img class="mini__cover" data-mini-cover src="" alt="" width="48" height="48">
        <span class="mini__text"><span class="tile__title" data-mini-title></span><span class="text-small text-secondary tile__title" data-mini-artist></span></span>
    </button>
    <button class="icon-btn" type="button" data-mini-prev aria-label="Précédent"><?= icon('chevronLeft', 20) ?></button>
    <button class="mini__toggle" type="button" data-mini-toggle aria-label="Pause">
        <span class="icon-play"><?= icon('play', 20) ?></span><span class="icon-pause"><?= icon('pause', 20) ?></span>
    </button>
    <button class="icon-btn" type="button" data-mini-next aria-label="Suivant"><?= icon('chevronRight', 20) ?></button>
    <button class="icon-btn mini__stop" type="button" data-mini-stop aria-label="Arrêter la musique et fermer le lecteur"><?= icon('x', 18) ?></button>
    <span class="mini__bar" aria-hidden="true"><span data-mini-fill></span></span>
</div>
<dialog class="full" data-full aria-labelledby="full-title">
    <div class="full__body">
        <div class="full__top">
            <button class="icon-btn" type="button" data-full-close aria-label="Fermer le lecteur"><?= icon('x', 20) ?></button>
        </div>
        <div class="full__stage" data-beat aria-hidden="true">
            <div class="full__sleeve"><img data-full-cover src="" alt=""></div>
            <div class="vinyl" data-vinyl><img data-full-cover src="" alt=""></div>
        </div>
        <div class="full__text">
            <h2 class="title eq" id="full-title" data-full-title data-eq></h2>
            <p class="text-secondary" data-full-artist></p>
        </div>
        <div class="full__progress">
            <canvas class="wave" data-wave aria-hidden="true"></canvas>
            <div class="player__bar" role="progressbar" aria-label="Progression" aria-valuemin="0" data-full-bar><span class="player__fill" data-full-fill></span></div>
            <p class="player__times text-small text-secondary"><span data-full-current>0:00</span><span data-full-total>0:30</span></p>
        </div>
        <div class="full__controls">
            <button class="icon-btn" type="button" data-full-shuffle aria-pressed="false" aria-label="Lecture aléatoire"><?= icon('shuffle', 20) ?></button>
            <button class="icon-btn" type="button" data-mini-prev aria-label="Précédent"><?= icon('chevronLeft', 24) ?></button>
            <button class="mini__toggle full__toggle" type="button" data-mini-toggle aria-label="Pause">
                <span class="icon-play"><?= icon('play', 28) ?></span><span class="icon-pause"><?= icon('pause', 28) ?></span>
            </button>
            <button class="icon-btn" type="button" data-mini-next aria-label="Suivant"><?= icon('chevronRight', 24) ?></button>
            <button class="icon-btn" type="button" data-full-like aria-label="Liker ce morceau"><?= icon('heart', 20) ?></button>
        </div>
        <div class="full__settings">
            <label class="full__volume"><?= icon('volume', 20) ?><span class="visually-hidden">Volume</span><input type="range" min="0" max="100" value="100" data-full-volume></label>
            <button class="icon-btn" type="button" data-full-repeat data-mode="off" aria-label="Répétition désactivée"><?= icon('repeat', 20) ?></button>
            <button class="icon-btn" type="button" data-add data-full-add aria-label="Ajouter à une playlist"><?= icon('plus', 20) ?></button>
        </div>
        <div class="full__options">
        <label class="full__sleep"><?= icon('moon', 20) ?><span>Minuterie</span>
            <select class="field__input" data-full-sleep>
                <option value="0">Désactivée</option>
                <option value="end">Fin du titre</option>
                <option value="5">5 minutes</option>
                <option value="15">15 minutes</option>
                <option value="30">30 minutes</option>
                <option value="60">1 heure</option>
            </select>
        </label>
        <label class="full__sleep"><?= icon('music', 20) ?><span>Fondu enchaîné</span>
            <select class="field__input" data-full-cross>
                <option value="0">Désactivé</option>
                <option value="2">2 secondes</option>
                <option value="3">3 secondes</option>
                <option value="5">5 secondes</option>
            </select>
        </label>
        </div>
        <section class="full__queue" aria-labelledby="queue-title">
            <h3 class="subtitle" id="queue-title">À suivre</h3>
            <ol data-full-queue></ol>
        </section>
    </div>
</dialog>
<dialog class="modal" data-add-dialog aria-labelledby="add-title">
    <h2 class="subtitle" id="add-title">Ajouter à une playlist</h2>
    <div class="queue-actions" data-queue-actions>
        <button class="btn btn--secondary btn--sm" type="button" data-queue-next>Lire ensuite</button>
        <button class="btn btn--secondary btn--sm" type="button" data-queue-last>Ajouter à la file</button>
        <a class="btn btn--secondary btn--sm" href="mix.php" data-similar hidden>Titres similaires</a>
        <a class="btn btn--secondary btn--sm" href="titre.php" data-track-page>Fiche du titre</a>
    </div>
    <p class="text-secondary" data-add-state role="status"></p>
    <ul class="picker__list" data-add-list></ul>
    <form class="form playlist-form" data-add-form>
        <label class="visually-hidden" for="add-name">Nom de la nouvelle playlist</label>
        <input class="field__input" id="add-name" name="name" type="text" required maxlength="60" autocomplete="off" placeholder="Nouvelle playlist">
        <button class="btn btn--primary" type="submit">Créer et ajouter</button>
    </form>
    <div class="modal__actions"><button class="btn btn--secondary" type="button" data-add-close>Fermer</button></div>
</dialog>
<p class="toast" data-music-toast role="status" hidden></p>
<audio data-mini-audio preload="none"></audio>
<audio data-mini-audio preload="none"></audio>
