import { useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { REGION_NAMES, REGION_SLUGS } from "../../data/regions.js";
import SitePage from "../../components/content/SitePage.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import Avatar from "../../components/cards/Avatar.jsx";
import Icon from "../../components/ui/Icon.jsx";

/* Associations membres du Réseau, filtrables par région (?region=kolda) */
export default function AssociationsPage() {
  const { t } = useTranslation();
  const [params, setParams] = useSearchParams();
  const region = REGION_SLUGS.includes(params.get("region")) ? params.get("region") : "";
  const { data: items, error, loading, retry } = useApi(region ? `/associations?region=${region}` : "/associations");

  return (
    <SitePage slug="associations-membres" crumbs={[{ label: t("nav.network") }]}>
      <section className="section section--mist listing">
        <div className="container">
          <div className="filters">
            <label className="select">
              <span className="select__label">{t("newsPage.region")}</span>
              <select value={region} onChange={(e) => setParams(e.target.value ? { region: e.target.value } : {}, { replace: true, preventScrollReset: true })}>
                <option value="">{t("newsPage.allRegions")}</option>
                {REGION_SLUGS.map((s) => (
                  <option key={s} value={s}>
                    {REGION_NAMES[s]}
                  </option>
                ))}
              </select>
            </label>
          </div>
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="partner" count={6} />
          ) : items.length === 0 ? (
            <EmptyState text={region ? t("associations.emptyRegion") : t("associations.empty")} />
          ) : (
            <ul className="policy-grid">
              {items.map((a) => (
                <li key={a.slug}>
                  <article className="policy-card association-card">
                    <div className="association-card__head">
                      {a.logo ? <img src={a.logo} alt="" className="association-card__logo" loading="lazy" /> : <Avatar name={a.name} size="md" />}
                      <div>
                        <h2 className="policy-card__title">{a.name}</h2>
                        {a.region && (
                          <p className="association-card__region">
                            <Icon name="pin" size={14} /> {a.region.name}
                          </p>
                        )}
                      </div>
                    </div>
                    {a.description && <p>{a.description}</p>}
                    {a.url && (
                      <div className="policy-card__foot">
                        <a href={a.url} target="_blank" rel="noopener noreferrer" className="link-arrow">
                          {t("partnersPage.visit")}
                          <span className="sr-only"> ({t("newWindow")})</span>
                        </a>
                      </div>
                    )}
                  </article>
                </li>
              ))}
            </ul>
          )}
        </div>
      </section>
    </SitePage>
  );
}
