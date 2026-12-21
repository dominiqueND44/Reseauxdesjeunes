import { useEffect } from "react";
import { useSettings } from "../components/layout/SettingsContext.jsx";

const SITE = "RJPAMGF/ME";

function setMeta(attr, name, content) {
  let el = document.head.querySelector(`meta[${attr}="${name}"]`);
  if (!content) {
    el?.remove();
    return;
  }
  if (!el) {
    el = document.createElement("meta");
    el.setAttribute(attr, name);
    document.head.appendChild(el);
  }
  el.setAttribute("content", content);
}

/* Coupe proprement un texte long pour la balise description */
function clip(text, max = 160) {
  const clean = String(text || "").replace(/\s+/g, " ").trim();
  if (clean.length <= max) return clean;
  return clean.slice(0, clean.lastIndexOf(" ", max - 1)) + "…";
}

/*
 * Met à jour le titre de l'onglet, la description et les balises Open Graph.
 * Sans description, le slogan du Réseau est utilisé. noindex pour les pages 404.
 * Passer null pour laisser un composant enfant (ex. page 404) gérer ces balises.
 */
export function useSeo(options = {}) {
  const settings = useSettings();
  const fallback = settings?.site?.slogan;
  const skip = options === null;
  const { title, description, noindex = false } = options ?? {};
  // Image de partage : celle de la page, sinon l'image par défaut réglée dans l'administration
  const image = options?.image || settings?.seo?.defaultImage || null;

  useEffect(() => {
    if (skip) return;
    const fullTitle = title ? `${title} - ${SITE}` : `${SITE} - ${settings?.site?.fullName || ""}`.replace(/ - $/, "");
    const desc = clip(description || fallback);
    document.title = fullTitle;
    setMeta("name", "description", desc);
    setMeta("property", "og:title", title || SITE);
    setMeta("property", "og:description", desc);
    setMeta("property", "og:image", image);
    setMeta("property", "og:url", window.location.href);
    setMeta("name", "twitter:card", image ? "summary_large_image" : "summary");
    setMeta("name", "robots", noindex ? "noindex" : null);
  }, [skip, title, description, image, noindex, fallback, settings?.site?.fullName]);
}
