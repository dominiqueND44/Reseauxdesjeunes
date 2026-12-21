import RichText from "../components/content/RichText.jsx";
import Icon from "../components/ui/Icon.jsx";
import SectionHead from "./SectionHead.jsx";

/* Bloc « Questions fréquentes » : accordéon natif (details / summary), utilisable au clavier */
export default function Faq({ data }) {
  const items = data.items ?? [];
  return (
    <section className="section section--mist">
      <div className="container detail__narrow">
        <SectionHead eyebrow={data.eyebrow} title={data.title} />
        <div className="faq">
          {items.map((q, i) => (
            <details key={i} className="faq__item">
              <summary>
                <span>{q.question}</span>
                <Icon name="chevron" size={20} />
              </summary>
              <RichText text={q.answer} className="prose faq__answer" />
            </details>
          ))}
        </div>
      </div>
    </section>
  );
}
