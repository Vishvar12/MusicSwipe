// Types partagés entre les scripts du site (aucun code produit : ce fichier ne sert qu'au contrôle de TypeScript).
// Chaque script est chargé par une balise <script> classique et expose son API sur window.

// Règles d'écoute communes (listen.ts)
interface MusicSwipeListenApi {
    attach(audio: HTMLAudioElement, options: {
        tick?: (position: number, total: number) => void;
        end?: () => void;
        fades?: () => number[];
    }): { position: () => number; left: () => number };
    total(): number;
    volume(): number;
    refresh(): void;
    read(key: string, fallback?: string | null): string | null;
    write(key: string, value: string): void;
    setVolume(value: number): void;
    format(seconds: number): string;
}

// Lecteur d'extraits de la page swipe (player.ts)
interface MusicSwipePlayerApi {
    load(url: string): void;
    stop(): void;
    toggle(): void;
    autoPlay(): void;
}

// Mini-lecteur qui garde la musique d'une page à l'autre (miniplayer.ts)
interface MusicSwipeHostApi {
    active(): boolean;
    pause(): void;
    players: HTMLAudioElement[];
    keep: Element[];
    show(content?: HTMLElement | null): void;
    ready?: () => void;
}

// Fond lumineux (light.ts)
interface MusicSwipeLightApi {
    cover(url?: string | null): void;
    peek(url?: string | null): void;
    theme(): void;
    rest(page?: Document | HTMLElement, url?: string | null): void;
    adopt(root: HTMLElement): void;
    colors(): number[][];
    lean(x: number): void;
    mood(name: string): void;
    pulse(x?: number, y?: number, strength?: number): void;
}

// Analyse du son (sound.ts)
interface MusicSwipeSoundApi {
    level(): number[]; // basses, médiums, aigus (0 à 1)
    follow(audio: HTMLMediaElement): void;
    draw(home: Document): void;
    playing(): boolean;
}

// Effets visuels (fx.ts)
interface MusicSwipeFxApi {
    title(element: Element, text: string): void;
    burst(x: number, y: number, amount?: number): void;
    boom(element: Element, strength?: number): void;
}

interface Window {
    MusicSwipeListen?: MusicSwipeListenApi;
    MusicSwipePlayer?: MusicSwipePlayerApi;
    MusicSwipeHost?: MusicSwipeHostApi;
    MusicSwipeLight?: MusicSwipeLightApi;
    MusicSwipeSound?: MusicSwipeSoundApi;
    MusicSwipeFx?: MusicSwipeFxApi;
    MusicSwipeFramed?: boolean;
    webkitOfflineAudioContext?: typeof OfflineAudioContext;
}

interface Navigator {
    standalone?: boolean; // Safari iOS : application ajoutée à l'écran d'accueil
    connection?: { saveData?: boolean; effectiveType?: string };
}
