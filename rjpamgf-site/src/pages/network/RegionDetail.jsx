import { Link, useParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useHref } from "../../hooks/useLang.js";
import { useSeo } from "../../hooks/useSeo.js";
import { REGION_NAMES } from "../../data/regions.js";
import PageHero from "../../components/content/PageHero.jsx";
import RichText from "../../components/content/RichText.jsx";
import { SkeletonGrid, SkeletonText } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import NewsCard from "../../components/cards/NewsCard.jsx";
import ProjectCard from "../../components/cards/ProjectCard.jsx";
import Icon from "../../components/ui/Icon.jsx";
import FocalPointCard from "../../components/cards/FocalPointCard.jsx";
import NotFound from "../NotFound.jsx";

export default function RegionDetail() {
  const { region: slug } = useParams();
  const { t } = useTranslation();
  const href = useHref();
  // Une adresse qui ne correspond à aucune des 14 régions est une 404 sans appel à l'API
  const known = Boolean(REGION_NAMES[slug]);
  const { data: r, error, retry } = useApi(known ? `/regions/${slug}` : null);
  const name = r?.name || REGION_NAMES[slug];

  useSeo(!known || error ? null : { title: name, description: r?.description || t("region.seo", { name }) });
  if (!known || error?.status === 404) return <NotFound />;

  return (
    <>
      <PageHero
        crumbs={[{ label: t("nav.network") }, { label: t("presence.title"), to: "le-reseau/presence-nationale" }, { label: name }]}
        eyebrow={t("region.eyebrow")}
        title={name}
      >
        <ul className="page-hero__meta">
          <li>
            <Icon name="user" size={16} />
            {t("focalPoint")} : {r ? r.focalPoint || t("toProvide") : "…"}
          </li>
          {r && (
            <li>
              <Icon name="flag" size={16} />
              {t("presence.projectsCount", { count: r.projects.length })}
            </li>
          )}
        </ul>
      </PageHero>

      {error ? (
        <section className="section">
          <div className="container">
            <ErrorState error={error} onRetry={retry} />
          </div>
        </section>
      ) : (
        <>
          <section className="section detail" aria-labelledby="region-about">
            <div className="container detail__grid">
              <div className="detail__main">
                <h2 id="region-about">{t("region.about")}</h2>
                {!r ? <SkeletonText lines={5} /> : r.description ? <RichText text={r.description} /> : <p className="detail__lead">{t("region.noDescription", { name })}</p>}
              </div>
              {r?.focalPoint && (
                <aside className="detail__aside" aria-label={t("focalPoint")}>
                  <p className="info-card__eyebrow info-card__eyebrow--light">{t("focalPoint")}</p>
                  <FocalPointCard
                    showRegionLink={false}
                    item={{
                      name: r.focalPoint,
                      photo: r.focalPointPhoto,
                      bio: r.focalPointBio,
                      phone: r.focalPointPhone,
                      email: r.focalPointEmail,
                      region: { slug, name },
                    }}
                  />
                </aside>
              )}
            </div>
          </section>

          <section className="section section--dark projects" aria-labelledby="region-projects">
            <div className="projects__bg" aria-hidden="true" />
            <div className="container">
              <div className="section-head">
                <p className="eyebrow">{t("projectsLabel")}</p>
                <h2 id="region-projects">{t("region.projects", { name })}</h2>
                <p>{t("region.projectsText", { name })}</p>
              </div>
              {!r ? (
                <SkeletonGrid variant="project" count={3} />
              ) : r.projects.length === 0 ? (
                <EmptyState text={t("region.noProjects")} />
              ) : (
                <div className="projects__grid">
                  {r.projects.map((p) => (
                    <ProjectCard key={p.slug} item={p} />
                  ))}
                </div>
              )}
            </div>
          </section>

          <section className="section section--mist" aria-labelledby="region-news">
            <div className="container">
              <div className="section-head section-head--action">
                <div>
                  <p className="eyebrow">{t("nav.news")}</p>
                  <h2 id="region-news">{t("region.news", { name })}</h2>
                  <p>{t("region.newsText", { name })}</p>
                </div>
                {r?.news.length > 0 && (
                  <Link to={`${href("actualites")}?region=${slug}`} className="btn btn--outline btn--sm">
                    {t("seeAll")} <Icon name="arrow" size={16} />
                  </Link>
                )}
              </div>
              {!r ? (
                <SkeletonGrid variant="news" count={3} />
              ) : r.news.length === 0 ? (
                <EmptyState text={t("region.noNews")} />
              ) : (
                <div className="news-grid news-grid--list">
                  {r.news.map((n) => (
                    <NewsCard key={n.slug} item={n} />
                  ))}
                </div>
              )}
            </div>
          </section>
        </>
      )}
    </>
  );
}
