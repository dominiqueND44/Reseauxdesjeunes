import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useHref, useLang } from "../../hooks/useLang.js";
import { formatDate } from "../../utils/format.js";
import { useSettings } from "../../components/layout/SettingsContext.jsx";
import SitePage from "../../components/content/SitePage.jsx";
import { SkeletonText } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import Icon from "../../components/ui/Icon.jsx";
import DocumentCard from "../../components/cards/DocumentCard.jsx";

/* Espace presse : contact presse (réglages), revue de presse, documents « presse » */
export default function PressPage() {
  const { t } = useTranslation();
  const href = useHref();
  const lang = useLang();
  const press = useSettings()?.press;
  const { data: articles, error, loading, retry } = useApi("/press-articles?limit=50");
  const { data: kits } = useApi("/documents?type=presse&limit=20");
  const hasContact = Boolean(press?.name || press?.email || press?.phone);

  return (
    <SitePage slug="espace-presse" crumbs={[{ label: t("nav.resources") }]}>
      <section className="section section--mist">
        <div className="container press-layout">
          <div>
            <h2 className="press-layout__title">{t("press.coverage")}</h2>
            {error ? (
              <ErrorState error={error} onRetry={retry} />
            ) : loading ? (
              <SkeletonText lines={6} />
            ) : articles.length === 0 ? (
              <EmptyState text={t("press.empty")} />
            ) : (
              <ul className="press-list">
                {articles.map((a) => (
                  <li key={a.id}>
                    <a href={a.url} target="_blank" rel="noopener noreferrer" className="press-item">
                      <span className="press-item__meta">
                        {[a.media, a.date && formatDate(a.date, lang)].filter(Boolean).join(" · ")}
                      </span>
                      <strong>{a.title}</strong>
                      <span className="press-item__more">
                        {t("press.read")} <Icon name="arrow" size={15} />
                        <span className="sr-only"> ({t("newWindow")})</span>
                      </span>
                    </a>
                  </li>
                ))}
              </ul>
            )}

            {kits?.length > 0 && (
              <>
                <h2 className="press-layout__title">{t("press.kits")}</h2>
                <ul className="doc-list doc-list--compact">
                  {kits.map((d) => (
                    <li key={d.slug}>
                      <DocumentCard doc={d} headingLevel={3} />
                    </li>
                  ))}
                </ul>
              </>
            )}
          </div>

          <aside className="press-contact" aria-labelledby="press-contact">
            <h2 id="press-contact">{t("press.contact")}</h2>
            {hasContact ? (
              <ul>
                {press.name && (
                  <li>
                    <Icon name="user" size={18} /> {press.name}
                  </li>
                )}
                {press.email && (
                  <li>
                    <Icon name="mail" size={18} /> <a href={`mailto:${press.email}`}>{press.email}</a>
                  </li>
                )}
                {press.phone && (
                  <li>
                    <Icon name="phone" size={18} /> <a href={`tel:${press.phone.replace(/\s/g, "")}`}>{press.phone}</a>
                  </li>
                )}
              </ul>
            ) : (
              <p>{t("press.noContact")}</p>
            )}
            <Link to={href("actualites/communiques")} className="btn btn--yellow btn--sm">
              {t("releases.title")} <Icon name="arrow" size={16} />
            </Link>
          </aside>
        </div>
      </section>
    </SitePage>
  );
}
