import { useCallback, useEffect, useRef } from "react";
import { useTranslation } from "react-i18next";
import { useSettings } from "../components/layout/SettingsContext.jsx";
import SitePage from "../components/content/SitePage.jsx";
import Icon from "../components/ui/Icon.jsx";
import { trackEvent } from "../api/analytics.js";

/* Page neutre si rien n'est réglé dans l'administration (GET /settings -> help.quickExitUrl) */
const DEFAULT_EXIT_URL = "https://www.google.com/search?q=m%C3%A9t%C3%A9o+dakar";

/*
 * « Besoin d'aide ? » : bandeau, numéros d'urgence, démarches et contact viennent des blocs de la page
 * (back-office). Le site ajoute seulement le bouton « Sortie rapide » et son raccourci clavier.
 */
export default function HelpPage() {
  const { t } = useTranslation();
  const settings = useSettings();
  const lastEsc = useRef(0);
  const exitUrl = settings?.help?.quickExitUrl || DEFAULT_EXIT_URL;

  // Quitte immédiatement le site, en remplaçant la page courante dans l'historique
  // Compté de façon anonyme (statistiques), puis départ immédiat
  const quickExit = useCallback(() => {
    trackEvent("quick_exit", { lang: document.documentElement.lang === "en" ? "en" : "fr" });
    window.location.replace(exitUrl);
  }, [exitUrl]);

  // Raccourci : deux appuis rapides sur Échap
  useEffect(() => {
    const onKey = (e) => {
      if (e.key !== "Escape") return;
      const now = Date.now();
      if (now - lastEsc.current < 800) quickExit();
      lastEsc.current = now;
    };
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [quickExit]);

  return (
    <>
      <button type="button" className="quick-exit" onClick={quickExit}>
        <Icon name="exit" size={20} />
        {t("help.exit")}
      </button>
      <SitePage
        slug="besoin-d-aide"
        heroChildren={
          <div className="help-exit">
            <button type="button" className="btn btn--red" onClick={quickExit}>
              <Icon name="exit" size={20} />
              {t("help.exit")}
            </button>
            <p>{t("help.exitHint")}</p>
          </div>
        }
      />
    </>
  );
}
