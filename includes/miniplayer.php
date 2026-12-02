<?php /** Mini-lecteur commun (miniplayer.js). */ ?>
<div class="mini" data-mini hidden>
    <img class="mini__cover" data-mini-cover src="" alt="" width="48" height="48">
    <div class="mini__text"><p class="tile__title" data-mini-title></p><p class="text-small text-secondary tile__title" data-mini-artist></p></div>
    <button class="icon-btn" type="button" data-mini-prev aria-label="Précédent"><?= icon('chevronLeft', 20) ?></button>
    <button class="mini__toggle" type="button" data-mini-toggle aria-label="Pause">
        <span class="icon-play"><?= icon('play', 20) ?></span><span class="icon-pause"><?= icon('pause', 20) ?></span>
    </button>
    <button class="icon-btn" type="button" data-mini-next aria-label="Suivant"><?= icon('chevronRight', 20) ?></button>
    <span class="mini__bar" aria-hidden="true"><span data-mini-fill></span></span>
</div>
<p class="toast" data-music-toast role="status" hidden></p>
<audio data-mini-audio preload="none"></audio>
