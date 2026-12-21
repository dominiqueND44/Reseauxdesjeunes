import Icon from "../components/ui/Icon.jsx";
import RichText from "../components/content/RichText.jsx";
import SectionHead from "./SectionHead.jsx";
import { useReveal } from "../hooks/useReveal.js";

/*
 * Vision et valeurs : à gauche, titre + présentation / historique du Réseau + objectifs
 * (un cadre par objectif, qui apparaissent l'un après l'autre) ; à droite, les cartes des valeurs.
 * Tout est modifiable dans le back-office (bloc « Vision et valeurs »).
 */
export default function Values({ data }) {
  const ref = useReveal();
  const objectivesRef = useReveal();
  const objectives = (data.objectives ?? []).filter((o) => o?.text);
  return (
    <section className="section section--mist values">
      <div className="container values__layout">
        <div className="values__head">
          <div className="values__intro">
            <SectionHead eyebrow={data.eyebrow} title={data.title} />
            {data.text && <RichText text={data.text} className="values__text" />}
          </div>
          {objectives.length > 0 && (
            <div className="values__objectives">
              {data.objectivesTitle && <h3 className="values__objectives-title">{data.objectivesTitle}</h3>}
              <ol className="values__goals reveal" ref={objectivesRef}>
                {objectives.map((o, i) => (
                  <li key={i} className="values__goal">
                    <span className="values__goal-num" aria-hidden="true">
                      {String(i + 1).padStart(2, "0")}
                    </span>
                    <p>{o.text}</p>
                  </li>
                ))}
              </ol>
            </div>
          )}
        </div>
        <div className="values__grid reveal" ref={ref}>
          {data.items.map((item, i) => (
            <article key={i} className={`value-card ${item.image ? "value-card--photo" : ""}`}>
              {/* Photo facultative choisie dans le back-office */}
              {item.image && (
                <div className="value-card__media">
                  <img src={item.image} alt={item.imageAlt || ""} loading="lazy" />
                </div>
              )}
              <div className="value-card__top">
                <span className="value-card__icon">
                  <Icon name={item.icon} size={26} />
                </span>
                <span className="value-card__num" aria-hidden="true">
                  {String(i + 1).padStart(2, "0")}
                </span>
              </div>
              <h3>{item.title}</h3>
              <p>{item.text}</p>
            </article>
          ))}
        </div>
      </div>
    </section>
  );
}
