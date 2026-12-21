import { Link, useParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useHref, useLang } from "../../hooks/useLang.js";
import { useSeo } from "../../hooks/useSeo.js";
import { formatDateRange } from "../../utils/format.js";
import PageHero from "../../components/content/PageHero.jsx";
import RichText from "../../components/content/RichText.jsx";
import { SkeletonText } from "../../components/content/Skeleton.jsx";
import { ErrorState } from "../../components/content/StatusMessage.jsx";
import Cover from "../../components/cards/Cover.jsx";
import Icon from "../../components/ui/Icon.jsx";
import NotFound from "../NotFound.jsx";

export default function EventDetail() {
  const { slug } = useParams();
  const { t } = useTranslation();
  const href = useHref();
  const lang = useLang();
  const { data: e, error, retry } = useApi(`/events/${slug}`);
  useSeo(error ? null : { title: e?.title, description: e?.summary, image: e?.image });

  if (error?.status === 404) return <NotFound />;

  return (
    <>
      <PageHero
        crumbs={[{ label: t("nav.news"), to: "actualites" }, { label: t("events.title"), to: "actualites/agenda" }, { label: e?.title }]}
        eyebrow={t("events.title")}
        title={error ? t("status.errorTitle") : e?.title}
      >
        {e && (
          <ul className="page-hero__meta">
            <li>
              <Icon name="calendar" size={16} />
              <time dateTime={e.startDate}>{formatDateRange(e.startDate, e.endDate, lang)}</time>
            </li>
            {e.time && (
              <li>
                <Icon name="clock" size={16} />
                {e.time}
              </li>
            )}
            {(e.place || e.region) && (
              <li>
                <Icon name="pin" size={16} />
                {[e.place, e.region?.name].filter((v, i, a) => v && a.indexOf(v) === i).join(", ")}
              </li>
            )}
          </ul>
        )}
      </PageHero>

      <section className="section detail">
        <div className="container detail__narrow">
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : !e ? (
            <SkeletonText lines={8} />
          ) : (
            <>
              {e.image && (
                <div className="detail__media">
                  <Cover image={e.image} tone={e.tone} eager />
                </div>
              )}
              {e.summary && <p className="detail__lead">{e.summary}</p>}
              <RichText text={e.body} />
              {e.registrationUrl && (
                <p>
                  <a href={e.registrationUrl} target="_blank" rel="noopener noreferrer" className="btn btn--red">
                    {t("events.register")} <Icon name="arrow" size={18} />
                    <span className="sr-only"> ({t("newWindow")})</span>
                  </a>
                </p>
              )}
              <Link to={href("actualites/agenda")} className="link-arrow">
                {t("events.back")}
              </Link>
            </>
          )}
        </div>
      </section>
    </>
  );
}
