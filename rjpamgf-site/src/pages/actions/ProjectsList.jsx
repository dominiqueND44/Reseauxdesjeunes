import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useHref } from "../../hooks/useLang.js";
import SitePage from "../../components/content/SitePage.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import ProjectCard from "../../components/cards/ProjectCard.jsx";
import Icon from "../../components/ui/Icon.jsx";

/* status : « en-cours » ou « realise » */
export default function ProjectsList({ status }) {
  const { t } = useTranslation();
  const href = useHref();
  const { data: items, error, loading, retry } = useApi(`/projects?status=${status}&limit=100`);

  const current = status === "en-cours";

  return (
    <SitePage
      slug={current ? "projets-en-cours" : "projets-realises"}
      crumbs={[{ label: t("nav.actions") }]}
      heroChildren={
        <Link to={href(current ? "nos-actions/projets-realises" : "nos-actions/projets-en-cours")} className="btn btn--outline-light btn--sm">
          {t(current ? "projectsPage.doneTitle" : "projectsPage.currentTitle")} <Icon name="arrow" size={16} />
        </Link>
      }
    >

      <section className="section section--dark projects">
        <div className="projects__bg" aria-hidden="true" />
        <div className="container">
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="project" count={3} />
          ) : items.length === 0 ? (
            <EmptyState text={t(current ? "projectsPage.emptyCurrent" : "projectsPage.emptyDone")} />
          ) : (
            <div className="projects__grid">
              {items.map((p) => (
                <ProjectCard key={p.slug} item={p} headingLevel={2} />
              ))}
            </div>
          )}
        </div>
      </section>
    </SitePage>
  );
}
