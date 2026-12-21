import { useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { NEWS_CATEGORIES, REGION_NAMES, REGION_SLUGS } from "../../data/regions.js";
import SitePage from "../../components/content/SitePage.jsx";
import Pills from "../../components/content/Pills.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import NewsCard from "../../components/cards/NewsCard.jsx";

/*
 * Liste des actualités, filtrée par catégorie (pastilles) et par région (liste déroulante).
 * Les filtres sont dans l'adresse : ?categorie=terrain&region=kolda
 * fixedCategory : page dédiée à une seule catégorie (ex. communiqués).
 */
export default function NewsList({ fixedCategory = null }) {
  const { t } = useTranslation();
  const [params, setParams] = useSearchParams();

  const fromUrl = params.get("categorie");
  const category = fixedCategory || (NEWS_CATEGORIES.includes(fromUrl) ? fromUrl : "");
  const region = REGION_SLUGS.includes(params.get("region")) ? params.get("region") : "";

  const query = new URLSearchParams({ limit: "50" });
  if (category) query.set("category", category);
  if (region) query.set("region", region);
  const { data: items, error, loading, retry } = useApi(`/news?${query}`);

  const page = fixedCategory ? "releases" : "newsPage";

  function update(key, value) {
    const next = new URLSearchParams(params);
    if (value) next.set(key, value);
    else next.delete(key);
    setParams(next, { replace: true, preventScrollReset: true });
  }

  const filtered = Boolean((category && !fixedCategory) || region);
  const crumbs = fixedCategory ? [{ label: t("nav.news"), to: "actualites" }] : [];

  return (
    <SitePage slug={fixedCategory ? "communiques" : "actualites"} crumbs={crumbs}>

      <section className="section section--mist listing">
        <div className="container">
          <div className="filters">
            {!fixedCategory && (
              <Pills
                label={t("newsPage.filterCategory")}
                value={category}
                onChange={(v) => update("categorie", v)}
                options={[
                  { value: "", label: t("newsPage.allCategories") },
                  ...NEWS_CATEGORIES.map((c) => ({ value: c, label: t(`newsPage.categories.${c}`) })),
                ]}
              />
            )}
            <label className="select">
              <span className="select__label">{t("newsPage.region")}</span>
              <select value={region} onChange={(e) => update("region", e.target.value)}>
                <option value="">{t("newsPage.allRegions")}</option>
                {REGION_SLUGS.map((s) => (
                  <option key={s} value={s}>
                    {REGION_NAMES[s]}
                  </option>
                ))}
              </select>
            </label>
          </div>

          <p className="listing__count" role="status" aria-live="polite">
            {items ? t("newsPage.count", { count: items.length }) : ""}
          </p>

          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="news" count={6} />
          ) : items.length === 0 ? (
            <EmptyState text={filtered ? t("newsPage.emptyFiltered") : t(`${page}.empty`)}>
              {filtered && (
                <button type="button" className="btn btn--outline btn--sm" onClick={() => setParams({}, { replace: true })}>
                  {t("newsPage.reset")}
                </button>
              )}
            </EmptyState>
          ) : (
            <div className="news-grid news-grid--list">
              {items.map((n) => (
                <NewsCard key={n.slug} item={n} headingLevel={2} />
              ))}
            </div>
          )}
        </div>
      </section>
    </SitePage>
  );
}
