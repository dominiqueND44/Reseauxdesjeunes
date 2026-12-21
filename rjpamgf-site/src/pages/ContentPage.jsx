import { Navigate, useLocation } from "react-router-dom";
import SitePage from "../components/content/SitePage.jsx";
import { useSettings } from "../components/layout/SettingsContext.jsx";
import { useHref } from "../hooks/useLang.js";
import { splitLangPath } from "../utils/langPath.js";

/*
 * Page composée uniquement d'un bandeau et de blocs, entièrement gérée dans le back-office :
 * qui sommes-nous, mot de la présidente, nos approches, idée de projet, pages légales...
 * - slug : page prévue par le site ;
 * - sans slug : page créée dans l'administration, cherchée par son adresse (route attrape-tout).
 * Une adresse de rubrique du menu (ex. /le-reseau) renvoie vers sa première page.
 */
export default function ContentPage({ slug, crumbs = [] }) {
  const { pathname } = useLocation();
  const settings = useSettings();
  const href = useHref();
  if (slug) return <SitePage key={slug} slug={slug} crumbs={crumbs} />;

  // Attendre le menu pour savoir si l'adresse est une rubrique (évite d'afficher la 404 un instant)
  if (!settings) return null;
  const path = decodeURIComponent(splitLangPath(pathname).path);
  const section = settings?.menu?.find((m) => m.path === path && m.children?.length);
  if (section) return <Navigate to={href(section.children[0].path)} replace />;

  return <SitePage key={path} path={path} crumbs={crumbs} />;
}
