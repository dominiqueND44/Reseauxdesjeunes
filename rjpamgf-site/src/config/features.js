/*
 * Interrupteurs des fonctionnalités du site.
 *
 * socialFeed : flux des publications des réseaux sociaux (bloc de l'accueil, page « Réseaux sociaux »,
 * entrée du menu et résultats de recherche). DÉSACTIVÉ en attendant la validation de la cellule
 * communication et la connexion des comptes réseaux côté backend.
 * Pour le réactiver : remplacer false par true, puis relancer « npm run build ».
 * Les icônes « Suivez-nous » (liens vers les comptes du Réseau) restent affichées dans tous les cas.
 */
export const FEATURES = {
  socialFeed: false,
};

/* Types de blocs du back-office masqués sur tout le site */
const HIDDEN_BLOCKS = FEATURES.socialFeed ? [] : ["social_feed"];

/* Adresses du site masquées (menu, recherche) ; la page elle-même renvoie vers sa rubrique */
const HIDDEN_PATHS = FEATURES.socialFeed ? [] : ["actualites/reseaux-sociaux"];

export const isHiddenBlock = (type) => HIDDEN_BLOCKS.includes(type);
export const isHiddenPath = (path) => HIDDEN_PATHS.includes(String(path ?? "").replace(/^\/+|\/+$/g, "").replace(/^(fr|en)\//, ""));
