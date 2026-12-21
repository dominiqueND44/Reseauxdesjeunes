import { Link, useParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useHref } from "../../hooks/useLang.js";
import { useSeo } from "../../hooks/useSeo.js";
import PageHero from "../../components/content/PageHero.jsx";
import RichText from "../../components/content/RichText.jsx";
import { SkeletonText } from "../../components/content/Skeleton.jsx";
import { ErrorState } from "../../components/content/StatusMessage.jsx";
import Icon from "../../components/ui/Icon.jsx";
import NotFound from "../NotFound.jsx";

export default function DomainDetail() {
  const { slug } = useParams();
  const { t } = useTranslation();
  const href = useHref();
  const { data: d, error, retry } = useApi(`/domains/${slug}`);

  useSeo(error ? null : { title: d?.title, description: d?.description });
  if (error?.status === 404) return <NotFound />;

  return (
    <>
      <PageHero
        crumbs={[{ label: t("nav.actions") }, { label: t("domainsPage.title"), to: "nos-actions/domaines" }, { label: d?.title }]}
        eyebrow={t("domainsPage.eyebrow")}
        title={error ? t("status.errorTitle") : d?.title}
      />

      <section className="section detail">
        <div className="container detail__narrow">
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : !d ? (
            <SkeletonText lines={7} />
          ) : d.description ? (
            <RichText text={d.description} />
          ) : (
            <p className="detail__lead">{t("domainsPage.noDescription")}</p>
          )}
          <div className="detail__actions">
            <Link to={href("nos-actions/domaines")} className="btn btn--outline btn--sm">
              {t("domainsPage.back")}
            </Link>
            <Link to={href("nos-actions/projets-en-cours")} className="btn btn--green btn--sm">
              {t("projectsPage.currentTitle")} <Icon name="arrow" size={16} />
            </Link>
          </div>
        </div>
      </section>
    </>
  );
}
