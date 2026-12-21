import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useLang } from "../../hooks/useLang.js";
import { formatDate } from "../../utils/format.js";
import SitePage from "../../components/content/SitePage.jsx";
import VideoPlayer from "../../components/content/VideoPlayer.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";

/* Vidéos : vignette cliquable, le lecteur n'est chargé qu'au clic */
export default function VideosPage() {
  const { t } = useTranslation();
  const lang = useLang();
  const { data: videos, error, loading, retry } = useApi("/videos?limit=50");

  return (
    <SitePage slug="videos" crumbs={[{ label: t("nav.resources") }]}>
      <section className="section section--mist listing">
        <div className="container">
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="news" count={4} />
          ) : videos.length === 0 ? (
            <EmptyState text={t("videos.empty")} />
          ) : (
            <ul className="video-grid">
              {videos.map((v) => (
                <li key={v.id}>
                  <article className="video-card">
                    <VideoPlayer embedUrl={v.embedUrl} file={v.file} title={v.title} thumbnail={v.thumbnail} />
                    <div className="video-card__body">
                      {v.date && (
                        <time dateTime={v.date} className="video-card__date">
                          {formatDate(v.date, lang)}
                        </time>
                      )}
                      <h2 className="video-card__title">{v.title}</h2>
                      {v.description && <p>{v.description}</p>}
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
