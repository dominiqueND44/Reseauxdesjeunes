import { useLocation } from "react-router-dom";
import { useSettings } from "../components/layout/SettingsContext.jsx";
import { splitLangPath } from "../utils/langPath.js";

/* Rubriques qui peuvent avoir leur propre image de bandeau (1er segment de l'adresse) */
const SECTIONS = ["le-reseau", "nos-actions", "actualites", "ressources", "s-engager", "contact", "besoin-d-aide"];

/*
 * Image de fond des bandeaux verts, réglée dans l'administration (GET /settings -> banners).
 * Image de la rubrique, sinon image par défaut, sinon null (l'étoile décorative reste affichée).
 * opacity : 5 à 60 (%), 20 par défaut.
 */
export function useBanner() {
  const settings = useSettings();
  const { pathname } = useLocation();
  const banners = settings?.banners;
  if (!banners) return { image: null, opacity: 0.2 };

  const section = splitLangPath(pathname).path.split("/")[0] || "";
  const image = (SECTIONS.includes(section) && banners[section]) || banners.default || null;
  const raw = Number(banners.opacity);
  const opacity = Number.isFinite(raw) && raw > 0 ? Math.min(Math.max(raw, 5), 60) / 100 : 0.2;
  return { image, opacity };
}
