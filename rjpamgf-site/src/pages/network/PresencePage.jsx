import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useHref } from "../../hooks/useLang.js";
import { REGION_NAMES } from "../../data/regions.js";
import SitePage from "../../components/content/SitePage.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import FocalPointCard from "../../components/cards/FocalPointCard.jsx";
import Icon from "../../components/ui/Icon.jsx";

export default function PresencePage() {
  const { t } = useTranslation();
  const href = useHref();
  const { data: regions, error, loading, retry } = useApi("/regions");
  const { data: focalPoints, error: focalError, retry: focalRetry } = useApi("/focal-points");

  // La carte est un bloc de la page (back-office), affiché avant les points focaux
  return (
    <SitePage slug="presence-nationale" crumbs={[{ label: t("nav.network") }]} blocksFirst blockProps={{ map: { large: true } }}>

      <section className="section" aria-labelledby="focal-points">
        <div className="container">
          <div className="section-head">
            <p className="eyebrow">{t("focal.eyebrow")}</p>
            <h2 id="focal-points">{t("focal.title")}</h2>
            <p>{t("focal.text")}</p>
          </div>
          {focalError ? (
            <ErrorState error={focalError} onRetry={focalRetry} />
          ) : !focalPoints ? (
            <SkeletonGrid variant="partner" count={3} />
          ) : focalPoints.length === 0 ? (
            <EmptyState text={t("focal.empty")} />
          ) : (
            <ul className="focal-grid">
              {focalPoints.map((f) => (
                <li key={f.region?.slug || f.name}>
                  <FocalPointCard item={f} />
                </li>
              ))}
            </ul>
          )}
        </div>
      </section>

      <section className="section section--mist" aria-labelledby="regions-list">
        <div className="container">
          <div className="section-head">
            <p className="eyebrow">{t("presence.listEyebrow")}</p>
            <h2 id="regions-list">{t("presence.listTitle")}</h2>
            <p>{t("presence.listText")}</p>
          </div>
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="region" count={6} />
          ) : (
            <ul className="regions-grid">
              {regions.map((r) => (
                <li key={r.slug}>
                  <Link to={href(`le-reseau/presence-nationale/${r.slug}`)} className="region-tile">
                    <span className="region-tile__name">{REGION_NAMES[r.slug] || r.slug}</span>
                    <span className="region-tile__row">
                      <Icon name="user" size={16} />
                      <span>
                        <span className="sr-only">{t("focalPoint")} : </span>
                        {r.focalPoint || t("toProvide")}
                      </span>
                    </span>
                    <span className="region-tile__row">
                      <Icon name="flag" size={16} />
                      <span>{t("presence.projectsCount", { count: r.projectsCount ?? 0 })}</span>
                    </span>
                    <Icon name="arrow" size={18} className="region-tile__arrow" />
                  </Link>
                </li>
              ))}
            </ul>
          )}
        </div>
      </section>
    </SitePage>
  );
}
