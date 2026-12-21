import { useTranslation } from "react-i18next";
import { useLang } from "../../hooks/useLang.js";
import { formatDate, formatSize } from "../../utils/format.js";
import Icon from "../ui/Icon.jsx";

/* Carte d'un document à télécharger : type, date, taille, couverture, bouton de téléchargement */
export default function DocumentCard({ doc: d, headingLevel = 2 }) {
  const { t } = useTranslation();
  const lang = useLang();
  const H = `h${headingLevel}`;
  const meta = [d.typeLabel, d.date && formatDate(d.date, lang, { month: "long", year: "numeric" }), formatSize(d.size, lang)].filter(Boolean);
  return (
    <article className="doc-card">
      <div className="doc-card__media" aria-hidden="true">
        {d.cover ? <img src={d.cover} alt="" loading="lazy" /> : <Icon name="book" size={34} />}
      </div>
      <div className="doc-card__body">
        <p className="doc-card__meta">{meta.join(" · ")}</p>
        <H className="doc-card__title">{d.title}</H>
        {d.summary && <p className="doc-card__summary">{d.summary}</p>}
        {d.file && (
          <a href={d.file} target="_blank" rel="noopener noreferrer" className="btn btn--green btn--sm doc-card__link">
            <Icon name="download" size={16} />
            {t("documents.download")}
            <span className="sr-only">
              {" "}
              : {d.title} (PDF{d.size ? `, ${formatSize(d.size, lang)}` : ""}, {t("newWindow")})
            </span>
          </a>
        )}
      </div>
    </article>
  );
}
