import { useTranslation } from "react-i18next";
import Icon from "../components/ui/Icon.jsx";
import SectionHead from "./SectionHead.jsx";

/* Bloc « Documents à télécharger » : liste de PDF */
export default function DocumentsBlock({ data }) {
  const { t } = useTranslation();
  const items = (data.items ?? []).filter((d) => d.file);
  return (
    <section className="section">
      <div className="container detail__narrow">
        <SectionHead eyebrow={data.eyebrow} title={data.title} />
        <ul className="file-list">
          {items.map((d, i) => (
            <li key={i}>
              <a href={d.file} className="download-card" target="_blank" rel="noopener noreferrer">
                <span className="download-card__icon" aria-hidden="true">
                  <Icon name="book" size={24} />
                </span>
                <span>
                  <strong>{d.title}</strong>
                  {d.summary && <span className="download-card__summary">{d.summary}</span>}
                  <small>PDF ({t("newWindow")})</small>
                </span>
              </a>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
