import { Link, useParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useHref, useLang } from "../../hooks/useLang.js";
import { useSeo } from "../../hooks/useSeo.js";
import { formatDate } from "../../utils/format.js";
import PageHero from "../../components/content/PageHero.jsx";
import RichText from "../../components/content/RichText.jsx";
import ShareButtons from "../../components/content/ShareButtons.jsx";
import { SkeletonGrid, SkeletonText } from "../../components/content/Skeleton.jsx";
import { ErrorState } from "../../components/content/StatusMessage.jsx";
import Cover from "../../components/cards/Cover.jsx";
import NewsCard from "../../components/cards/NewsCard.jsx";
import Icon from "../../components/ui/Icon.jsx";
import NotFound from "../NotFound.jsx";

export default function NewsDetail() {
  const { slug } = useParams();
  const { t } = useTranslation();
  const href = useHref();
  const lang = useLang();
  const { data: n, error, retry } = useApi(`/news/${slug}`);
  // Les autres actualités ne sont chargées qu'une fois l'article affiché
  const { data: latest } = useApi(n ? "/news?limit=4" : null);
  const more = latest?.filter((x) => x.slug !== slug).slice(0, 3) ?? [];

  useSeo(error ? null : { title: n?.title, description: n?.excerpt, image: n?.image });

  if (error?.status === 404) return <NotFound />;

  const crumbs = [{ label: t("nav.news"), to: "actualites" }, { label: n?.title }];

  return (
    <>
      <PageHero crumbs={crumbs} eyebrow={n?.category} title={error ? t("status.errorTitle") : n?.title}>
        {n && (
          <ul className="page-hero__meta">
            <li>
              <Icon name="calendar" size={16} />
              <time dateTime={n.date}>{formatDate(n.date, lang)}</time>
            </li>
            {n.region && (
              <li>
                <Icon name="pin" size={16} />
                {n.regionSlug ? <Link to={href(`le-reseau/presence-nationale/${n.regionSlug}`)}>{n.region}</Link> : n.region}
              </li>
            )}
          </ul>
        )}
      </PageHero>

      <section className="section detail">
        <div className="container">
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : (
            <div className="detail__grid">
              <article className="detail__main">
                <div className="detail__media">
                  {n ? <Cover image={n.image} alt="" tone={n.tone} label={n.category} eager /> : <span className="skeleton skeleton--media" />}
                </div>
                {n ? (
                  <>
                    {n.excerpt && <p className="detail__lead">{n.excerpt}</p>}
                    <RichText text={n.body} />
                  </>
                ) : (
                  <SkeletonText lines={8} />
                )}
              </article>

              <aside className="detail__aside">
                {n?.project && (
                  <div className="info-card">
                    <p className="info-card__eyebrow">{t("article.relatedProject")}</p>
                    <p className="info-card__title">{n.project.title}</p>
                    <Link to={href(`nos-actions/projets/${n.project.slug}`)} className="link-arrow">
                      {t("seeProject")} <Icon name="arrow" size={18} />
                    </Link>
                  </div>
                )}
                {n && <ShareButtons title={n.title} />}
                <Link to={href("actualites")} className="btn btn--outline btn--sm">
                  {t("article.back")}
                </Link>
              </aside>
            </div>
          )}
        </div>
      </section>

      {n && (
        <section className="section section--mist" aria-labelledby="more-news">
          <div className="container">
            <div className="section-head">
              <p className="eyebrow">{t("nav.news")}</p>
              <h2 id="more-news">{t("article.more")}</h2>
              <p>{t("article.moreText")}</p>
            </div>
            {latest ? (
              <div className="news-grid news-grid--list">
                {more.map((x) => (
                  <NewsCard key={x.slug} item={x} />
                ))}
              </div>
            ) : (
              <SkeletonGrid variant="news" count={3} />
            )}
          </div>
        </section>
      )}
    </>
  );
}
