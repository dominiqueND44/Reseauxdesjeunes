import { Link, useParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useHref, useLang } from "../../hooks/useLang.js";
import { useSeo } from "../../hooks/useSeo.js";
import { formatDate } from "../../utils/format.js";
import PageHero from "../../components/content/PageHero.jsx";
import RichText from "../../components/content/RichText.jsx";
import { SkeletonText } from "../../components/content/Skeleton.jsx";
import { ErrorState } from "../../components/content/StatusMessage.jsx";
import Icon from "../../components/ui/Icon.jsx";
import NotFound from "../NotFound.jsx";

export default function PolicyDetail() {
  const { slug } = useParams();
  const { t } = useTranslation();
  const href = useHref();
  const lang = useLang();
  const { data: p, error, retry } = useApi(`/policies/${slug}`);

  useSeo(error ? null : { title: p?.title, description: p?.summary });
  if (error?.status === 404) return <NotFound />;

  return (
    <>
      <PageHero
        crumbs={[{ label: t("nav.network") }, { label: t("policies.title"), to: "le-reseau/nos-politiques" }, { label: p?.title }]}
        eyebrow={t("policies.eyebrow")}
        title={error ? t("status.errorTitle") : p?.title}
        text={p?.summary}
      >
        {p?.updatedAt && (
          <ul className="page-hero__meta">
            <li>
              <Icon name="calendar" size={16} />
              {t("policies.updated", { date: formatDate(p.updatedAt, lang) })}
            </li>
          </ul>
        )}
      </PageHero>

      <section className="section detail">
        <div className="container detail__narrow">
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : !p ? (
            <SkeletonText lines={8} />
          ) : (
            <>
              {p.file && (
                <a href={p.file} className="download-card" target="_blank" rel="noopener noreferrer">
                  <span className="download-card__icon" aria-hidden="true">
                    <Icon name="book" size={26} />
                  </span>
                  <span>
                    <strong>{t("policies.download")}</strong>
                    <small>PDF ({t("newWindow")})</small>
                  </span>
                  <Icon name="arrow" size={20} className="download-card__arrow" />
                </a>
              )}
              {p.body ? <RichText text={p.body} /> : !p.file && <p className="detail__lead">{t("policies.noBody")}</p>}
            </>
          )}
          <div className="detail__actions">
            <Link to={href("le-reseau/nos-politiques")} className="btn btn--outline btn--sm">
              {t("policies.back")}
            </Link>
          </div>
        </div>
      </section>
    </>
  );
}
