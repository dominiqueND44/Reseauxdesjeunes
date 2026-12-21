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
import Cover from "../../components/cards/Cover.jsx";
import Icon from "../../components/ui/Icon.jsx";
import NotFound from "../NotFound.jsx";

function Period({ start, end }) {
  const { t } = useTranslation();
  const lang = useLang();
  const opts = { month: "long", year: "numeric" };
  if (start && end) return t("project.fromTo", { start: formatDate(start, lang, opts), end: formatDate(end, lang, opts) });
  if (start) return t("project.since", { date: formatDate(start, lang, opts) });
  if (end) return t("project.until", { date: formatDate(end, lang, opts) });
  return null;
}

export default function ProjectDetail() {
  const { slug } = useParams();
  const { t } = useTranslation();
  const href = useHref();
  const { data: p, error, retry } = useApi(`/projects/${slug}`);

  useSeo(error ? null : { title: p?.title, description: p?.summary, image: p?.image });
  if (error?.status === 404) return <NotFound />;

  const done = p?.status === "realise";
  const listPath = done ? "nos-actions/projets-realises" : "nos-actions/projets-en-cours";
  const listLabel = t(done ? "projectsPage.doneTitle" : "projectsPage.currentTitle");
  const sections = [
    ["description", t("project.description")],
    ["target", t("project.target")],
    ["results", t("project.results")],
  ].filter(([key]) => p?.[key]);

  return (
    <>
      <PageHero
        crumbs={[{ label: t("nav.actions") }, { label: listLabel, to: listPath }, { label: p?.title }]}
        eyebrow={p?.donor}
        title={error ? t("status.errorTitle") : p?.title}
        text={p?.summary}
      >
        {p?.status && <span className={`status-badge status-badge--${p.status}`}>{t(`project.status.${p.status}`)}</span>}
      </PageHero>

      <section className="section detail">
        <div className="container">
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : (
            <div className="detail__grid">
              <article className="detail__main">
                <div className="detail__media">
                  {p ? <Cover image={p.image} alt="" tone={p.tone} label={p.donor} eager /> : <span className="skeleton skeleton--media" />}
                </div>
                {!p ? (
                  <SkeletonText lines={8} />
                ) : sections.length === 0 ? (
                  <p className="detail__lead">{t("project.noDetails")}</p>
                ) : (
                  sections.map(([key, label]) => (
                    <div key={key} className="detail__block">
                      <h2>{label}</h2>
                      <RichText text={p[key]} />
                    </div>
                  ))
                )}
              </article>

              <aside className="detail__aside">
                <div className="info-card">
                  <p className="info-card__eyebrow">{t("project.facts")}</p>
                  {p ? (
                    <dl className="facts">
                      {p.donor && (
                        <div>
                          <dt>{t("project.donor")}</dt>
                          <dd>{p.donor}</dd>
                        </div>
                      )}
                      {p.zone && (
                        <div>
                          <dt>{t("project.zone")}</dt>
                          <dd>{p.zone}</dd>
                        </div>
                      )}
                      {(p.startDate || p.endDate) && (
                        <div>
                          <dt>{t("project.period")}</dt>
                          <dd>
                            <Period start={p.startDate} end={p.endDate} />
                          </dd>
                        </div>
                      )}
                      {p.regions?.length > 0 && (
                        <div>
                          <dt>{t("project.regions")}</dt>
                          <dd>
                            <ul className="chips">
                              {p.regions.map((r) => (
                                <li key={r.slug}>
                                  <Link to={href(`le-reseau/presence-nationale/${r.slug}`)} className="chip">
                                    <Icon name="pin" size={14} /> {r.name}
                                  </Link>
                                </li>
                              ))}
                            </ul>
                          </dd>
                        </div>
                      )}
                    </dl>
                  ) : (
                    <SkeletonText lines={4} />
                  )}
                </div>
                <Link to={href(listPath)} className="btn btn--outline btn--sm">
                  {t("project.back")}
                </Link>
              </aside>
            </div>
          )}
        </div>
      </section>
    </>
  );
}
