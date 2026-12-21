/*
 * Adresses du site selon la langue.
 * - Français (langue par défaut) : sans préfixe, ex. /actualites
 * - Anglais : préfixe /en, ex. /en/actualites
 * Les anciennes adresses /fr/... sont redirigées vers la version sans préfixe (voir App.jsx).
 */
export const DEFAULT_LANG = "fr";
export const PREFIXED_LANGS = ["en"];

/* Sépare la langue et l'adresse de page : "/en/actualites" -> { lang: "en", path: "actualites" } */
export function splitLangPath(pathname = "/") {
  const clean = String(pathname).replace(/^\/+/, "");
  const [first, ...rest] = clean.split("/");
  if (PREFIXED_LANGS.includes(first)) return { lang: first, path: rest.join("/").replace(/\/+$/, "") };
  return { lang: DEFAULT_LANG, path: clean.replace(/\/+$/, "") };
}

/* Construit l'adresse d'une page dans une langue : ("fr", "actualites") -> "/actualites" */
export function buildPath(lang, path = "") {
  const p = String(path ?? "").replace(/^\/+/, "");
  if (lang === DEFAULT_LANG || !PREFIXED_LANGS.includes(lang)) return `/${p}`;
  return `/${lang}${p ? `/${p}` : ""}`;
}
