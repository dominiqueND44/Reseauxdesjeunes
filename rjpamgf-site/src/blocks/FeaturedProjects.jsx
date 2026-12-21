import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../hooks/useApi.js";
import { useHref } from "../hooks/useLang.js";
import { useReveal } from "../hooks/useReveal.js";
import Icon from "../components/ui/Icon.jsx";
import ProjectCard from "../components/cards/ProjectCard.jsx";
import SectionHead from "./SectionHead.jsx";

export default function FeaturedProjects({ data }) {
  const { data: items } = useApi("/projects?featured=1&limit=3");
  const href = useHref();
  const { t } = useTranslation();
  const ref = useReveal();

  return (
    <section className="section section--dark projects">
      <div className="projects__bg" aria-hidden="true" />
      <div className="container">
        <SectionHead
          eyebrow={data.eyebrow}
          title={data.title}
          text={data.text}
          action={
            <Link to={href("nos-actions/projets-en-cours")} className="btn btn--yellow btn--sm">
              {t("seeAll")} <Icon name="arrow" size={16} />
            </Link>
          }
        />
        <div className="projects__grid reveal" ref={ref}>
          {items?.map((p) => (
            <ProjectCard key={p.slug} item={p} />
          ))}
        </div>
      </div>
    </section>
  );
}
