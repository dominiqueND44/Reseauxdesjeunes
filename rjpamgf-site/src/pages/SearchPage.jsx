import { isHiddenPath } from "../config/features.js";
import { useEffect, useRef } from "react";
import { Link, useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../hooks/useApi.js";
import { useHref, useLang } from "../hooks/useLang.js";
import { formatDate } from "../utils/format.js";
import SitePage from "../components/content/SitePage.jsx";
import { SkeletonText } from "../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../components/content/StatusMessage.jsx";
import Icon from "../components/ui/Icon.jsx";
import { trackEvent } from "../api/analytics.js";

const TYPE_ICON = { news: "megaphone", project: "flag", domain: "spark", policy: "shield", page: "book", document: "download", event: "calendar" };

/* Recherche dans tout le site : la saisie est reflétée dans l'adresse (?q=), 2 caractères minimum */
export default function SearchPage() {
  const { t } = useTranslation();
  const href = useHref();
  const lang = useLang();
  const [params, setParams] = useSearchParams();
  const q = (params.get("q") ?? "").trim();
  const inputRef = useRef(null);
  const { data: rawResults, error, loading, retry } = useApi(q.length >= 2 ? `/search?q=${encodeURIComponent(q)}&limit=50` : null);

  // Statistiques : recherches et recherches sans résultat (contenus à créer)
  // Les rubriques désactivées (src/config/features.js) n'apparaissent pas dans les résultats
  const results = rawResults?.filter((r) => !isHiddenPath(r.path)) ?? null;

  useEffect(() => {
    if (results) trackEvent("search", { label: q, value: results.length, lang });
  }, [results, q, lang]);

  useEffect(() => {
    if (!q) inputRef.current?.focus();
  }, [q]);

  function onSubmit(e) {
    e.preventDefault();
    const value = String(new FormData(e.currentTarget).get("q") ?? "").trim();
    setParams(value ? { q: value } : {});
  }

  return (
    <SitePage
      slug="recherche"
      heroChildren={
        // key : le champ reprend la recherche de l'adresse (bouton Précédent du navigateur)
        <form key={q} className="search-form" role="search" onSubmit={onSubmit}>
          <label htmlFor="search-q" className="sr-only">
            {t("searchPage.label")}
          </label>
          <input id="search-q" name="q" ref={inputRef} type="search" defaultValue={q} placeholder={t("searchPage.placeholder")} minLength={2} />
          <button type="submit" className="btn btn--yellow">
            <Icon name="search" size={18} />
            {t("search")}
          </button>
        </form>
      }
    >
      <section className="section section--mist listing">
        <div className="container detail__narrow">
          {q.length < 2 ? (
            <p className="search-hint">{t("searchPage.hint")}</p>
          ) : error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonText lines={8} />
          ) : (
            <>
              <p className="listing__count" role="status" aria-live="polite">
                {t("searchPage.count", { count: results.length, q })}
              </p>
              {results.length === 0 ? (
                <EmptyState text={t("searchPage.empty", { q })} />
              ) : (
                <ol className="search-results">
                  {results.map((r, i) => (
                    <li key={`${r.type}-${r.path}-${i}`} className="search-result">
                      <span className="search-result__icon" aria-hidden="true">
                        <Icon name={TYPE_ICON[r.type] ?? "book"} size={20} />
                      </span>
                      <div>
                        <p className="search-result__meta">
                          <span className="tag">{t(`searchPage.types.${r.type}`, { defaultValue: r.type })}</span>
                          {r.date && <time dateTime={r.date}>{formatDate(r.date, lang)}</time>}
                        </p>
                        <h2 className="search-result__title">
                          <Link to={href(r.path)}>{r.title}</Link>
                        </h2>
                        {r.excerpt && <p className="search-result__excerpt">{r.excerpt}</p>}
                      </div>
                    </li>
                  ))}
                </ol>
              )}
            </>
          )}
        </div>
      </section>
    </SitePage>
  );
}
