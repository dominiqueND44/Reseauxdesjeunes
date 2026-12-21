import { useEffect } from "react";
import { Outlet, useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { splitLangPath } from "../../utils/langPath.js";
import { trackPageView } from "../../api/analytics.js";
import { SettingsProvider } from "./SettingsContext.jsx";
import Header from "./Header.jsx";
import Footer from "./Footer.jsx";
import ScrollTop from "./ScrollTop.jsx";

export default function Layout() {
  const { i18n, t } = useTranslation();
  const { pathname } = useLocation();
  // Langue lue dans l'adresse : /en/... = anglais, sinon français (sans préfixe)
  const { lang, path } = splitLangPath(pathname);

  useEffect(() => {
    i18n.changeLanguage(lang);
    document.documentElement.lang = lang;
  }, [lang, i18n]);

  useEffect(() => {
    window.scrollTo(0, 0);
  }, [pathname]);

  // Statistiques (sans cookie) : une page vue par adresse affichée
  useEffect(() => {
    trackPageView(path, lang);
  }, [path, lang]);

  return (
    <SettingsProvider>
      <a href="#contenu" className="skip-link">
        {t("skip")}
      </a>
      <Header />
      <main id="contenu" tabIndex={-1}>
        <Outlet />
      </main>
      <Footer />
      <ScrollTop />
    </SettingsProvider>
  );
}
