import { Link, useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { LANGS } from "../../i18n/index.js";
import { useLang } from "../../hooks/useLang.js";
import { buildPath, splitLangPath } from "../../utils/langPath.js";

export default function LanguageSwitch() {
  const lang = useLang();
  const { pathname, search } = useLocation();
  const { t } = useTranslation();
  // Même page (et mêmes filtres) dans l'autre langue : /actualites <-> /en/actualites
  const swap = (l) => buildPath(l, splitLangPath(pathname).path) + search;

  return (
    <nav className="lang-switch" aria-label={t("language")}>
      {LANGS.map((l) => (
        <Link key={l} to={swap(l)} hrefLang={l} aria-current={l === lang ? "true" : undefined} className={l === lang ? "is-active" : ""}>
          {l.toUpperCase()}
        </Link>
      ))}
    </nav>
  );
}
