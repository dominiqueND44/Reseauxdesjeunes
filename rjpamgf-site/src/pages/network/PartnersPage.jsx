import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useHref } from "../../hooks/useLang.js";
import { useApi } from "../../hooks/useApi.js";
import SitePage from "../../components/content/SitePage.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import Icon from "../../components/ui/Icon.jsx";

function PartnerTile({ partner: p }) {
  const { t } = useTranslation();
  const inner = (
    <>
      <span className="partner-tile__logo">
        {p.logo ? <img src={p.logo} alt="" loading="lazy" /> : <span className="partner-tile__initials" aria-hidden="true">{initials(p.name)}</span>}
      </span>
      <span className="partner-tile__name">{p.name}</span>
      {p.url && (
        <span className="partner-tile__link">
          {t("partnersPage.visit")} <Icon name="arrow" size={16} />
          <span className="sr-only"> ({t("newWindow")})</span>
        </span>
      )}
    </>
  );
  return p.url ? (
    <a href={p.url} target="_blank" rel="noopener noreferrer" className="partner-tile">
      {inner}
    </a>
  ) : (
    <div className="partner-tile">{inner}</div>
  );
}

// Petits mots ignorés : « Plateforme des Femmes pour la Paix » donne « PFP »
const MINOR_WORDS = new Set(["de", "des", "du", "la", "le", "les", "et", "pour", "en", "au", "aux", "of", "the", "and", "for"]);

function initials(name) {
  return String(name)
    .split(/\s+/)
    .filter((w) => !MINOR_WORDS.has(w.toLowerCase()) && (w.length > 2 || /^[A-Z]/.test(w)))
    .map((w) => w[0])
    .slice(0, 3)
    .join("")
    .toUpperCase();
}

export default function PartnersPage() {
  const { t } = useTranslation();
  const href = useHref();
  const { data: items, error, loading, retry } = useApi("/partners");

  return (
    <SitePage slug="partenaires" crumbs={[{ label: t("nav.network") }]}>
      <section className="section section--mist">
        <div className="container">
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="partner" count={8} />
          ) : items.length === 0 ? (
            <EmptyState text={t("partnersPage.empty")} />
          ) : (
            <ul className="partners-grid">
              {items.map((p) => (
                <li key={p.name}>
                  <PartnerTile partner={p} />
                </li>
              ))}
            </ul>
          )}
        </div>
      </section>
      {/* Inscription des partenaires : page « S'engager » */}
      <section className="section">
        <div className="container">
          <div className="partner-cta">
            <span className="partner-cta__icon" aria-hidden="true">
              <Icon name="hand" size={34} />
            </span>
            <div>
              <h2>{t("partnersPage.ctaTitle")}</h2>
              <p>{t("partnersPage.ctaText")}</p>
            </div>
            <Link to={`${href("s-engager")}#formulaire`} className="btn btn--yellow">
              {t("partnersPage.ctaButton")}
              <Icon name="arrow" size={18} />
            </Link>
          </div>
        </div>
      </section>
    </SitePage>
  );
}
