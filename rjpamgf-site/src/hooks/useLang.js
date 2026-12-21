import { useLocation } from "react-router-dom";
import { buildPath, splitLangPath } from "../utils/langPath.js";

/* Langue de la page courante : "en" si l'adresse commence par /en, sinon "fr" (sans préfixe) */
export function useLang() {
  const { pathname } = useLocation();
  return splitLangPath(pathname).lang;
}

/* Construit un lien interne dans la langue courante : href("actualites") -> "/actualites" ou "/en/actualites" */
export function useHref() {
  const lang = useLang();
  return (path = "") => buildPath(lang, path);
}
