import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useHref } from "../../hooks/useLang.js";
import Icon from "../ui/Icon.jsx";
import Avatar from "./Avatar.jsx";

/* Point focal régional : photo, nom, région, présentation et contacts (si publiés) */
export default function FocalPointCard({ item: f, showRegionLink = true, headingLevel = 3 }) {
  const { t } = useTranslation();
  const href = useHref();
  const H = `h${headingLevel}`;
  return (
    <article className="focal-card">
      <Avatar name={f.name} photo={f.photo} size="lg" />
      <div className="focal-card__body">
        <p className="focal-card__region">
          <Icon name="pin" size={14} /> {t("focal.of", { region: f.region?.name })}
        </p>
        <H className="focal-card__name">{f.name}</H>
        {f.bio && <p className="focal-card__bio">{f.bio}</p>}
        {(f.phone || f.email) && (
          <ul className="focal-card__contact">
            {f.phone && (
              <li>
                <Icon name="phone" size={15} />
                <a href={`tel:${f.phone.replace(/\s/g, "")}`}>{f.phone}</a>
              </li>
            )}
            {f.email && (
              <li>
                <Icon name="mail" size={15} />
                <a href={`mailto:${f.email}`}>{f.email}</a>
              </li>
            )}
          </ul>
        )}
        {showRegionLink && f.region?.slug && (
          <Link to={href(`le-reseau/presence-nationale/${f.region.slug}`)} className="link-arrow">
            {t("seeRegion")}
            <span className="sr-only"> : {f.region.name}</span> <Icon name="arrow" size={16} />
          </Link>
        )}
      </div>
    </article>
  );
}
