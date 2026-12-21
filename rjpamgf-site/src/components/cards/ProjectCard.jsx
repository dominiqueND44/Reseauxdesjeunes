import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useHref } from "../../hooks/useLang.js";
import Icon from "../ui/Icon.jsx";
import Cover from "./Cover.jsx";

/* Carte projet, prévue pour un fond vert profond (section--dark) */
export default function ProjectCard({ item: p, headingLevel = 3 }) {
  const href = useHref();
  const { t } = useTranslation();
  const H = `h${headingLevel}`;
  return (
    <article className="project-card">
      <div className="project-card__media">
        <Cover image={p.image} tone={p.tone} label={p.donor} />
      </div>
      <div className="project-card__body">
        {p.donor && <p className="project-card__donor">{p.donor}</p>}
        <H className="project-card__title">{p.title}</H>
        {p.summary && <p className="project-card__summary">{p.summary}</p>}
        <div className="project-card__foot">
          {p.zone && (
            <span className="project-card__zone">
              <Icon name="pin" size={15} /> {p.zone}
            </span>
          )}
          <Link to={href(`nos-actions/projets/${p.slug}`)} className="link-arrow">
            {t("seeProject")}
            <span className="sr-only"> : {p.title}</span> <Icon name="arrow" size={18} />
          </Link>
        </div>
      </div>
    </article>
  );
}
