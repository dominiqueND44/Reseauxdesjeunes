import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useHref, useLang } from "../../hooks/useLang.js";
import { formatDate } from "../../utils/format.js";
import SitePage from "../../components/content/SitePage.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import Cover from "../../components/cards/Cover.jsx";

/* Albums photos : couverture, titre, date, nombre de photos */
export default function PhotosPage() {
  const { t } = useTranslation();
  const href = useHref();
  const lang = useLang();
  const { data: albums, error, loading, retry } = useApi("/albums");

  return (
    <SitePage slug="photos" crumbs={[{ label: t("nav.resources") }]}>
      <section className="section section--mist listing">
        <div className="container">
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="news" count={6} />
          ) : albums.length === 0 ? (
            <EmptyState text={t("photos.empty")} />
          ) : (
            <ul className="album-grid">
              {albums.map((a, i) => (
                <li key={a.slug}>
                  <article className="album-card">
                    <div className="album-card__media">
                      <Cover image={a.cover} tone={["green", "yellow", "red"][i % 3]} />
                      <span className="album-card__count">{t("photos.count", { count: a.count })}</span>
                    </div>
                    <div className="album-card__body">
                      <h2 className="album-card__title">
                        <Link to={href(`ressources/photos/${a.slug}`)}>{a.title}</Link>
                      </h2>
                      {a.date && <time dateTime={a.date}>{formatDate(a.date, lang)}</time>}
                    </div>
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
