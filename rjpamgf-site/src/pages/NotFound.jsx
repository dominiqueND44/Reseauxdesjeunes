import { useEffect } from "react";
import { Link, useLocation } from "react-router-dom";
import { trackEvent } from "../api/analytics.js";
import { useTranslation } from "react-i18next";
import { useHref } from "../hooks/useLang.js";
import { useSeo } from "../hooks/useSeo.js";
import Icon from "../components/ui/Icon.jsx";
import { useBanner } from "../hooks/useBanner.js";
import BannerImage from "../components/content/BannerImage.jsx";
import HeroDecor from "../components/content/HeroDecor.jsx";
import { splitLangPath } from "../utils/langPath.js";

/* Page 404 : adresse inconnue ou contenu introuvable (slug inexistant) */
export default function NotFound() {
  const { t } = useTranslation();
  const href = useHref();
  useSeo({ title: t("notFoundPage.title"), description: t("notFound"), noindex: true });
  const { image, opacity } = useBanner();
  const { pathname } = useLocation();

  // Statistiques : adresses introuvables (liens cassés à corriger)
  useEffect(() => {
    const { path, lang } = splitLangPath(pathname);
    trackEvent("not_found", { label: path, lang });
  }, [pathname]);

  return (
    <section className={`page-hero page-hero--404 ${image ? "page-hero--has-image" : ""}`}>
      {image ? <BannerImage image={image} opacity={opacity} /> : <HeroDecor />}
      <div className="container">
        <p className="page-hero__code" aria-hidden="true">
          404
        </p>
        <h1>{t("notFoundPage.title")}</h1>
        <p className="page-hero__text">{t("notFound")}</p>
        <div className="page-hero__actions">
          <Link to={href()} className="btn btn--yellow">
            <Icon name="home" size={18} />
            {t("placeholder.back")}
          </Link>
          <Link to={href("actualites")} className="btn btn--outline-light">
            {t("notFoundPage.news")}
          </Link>
          <Link to={href("contact")} className="btn btn--outline-light">
            {t("contactPage.title")}
          </Link>
        </div>
      </div>
      <div className="tricolor page-hero__flag" aria-hidden="true">
        <span />
        <span />
        <span />
      </div>
    </section>
  );
}
