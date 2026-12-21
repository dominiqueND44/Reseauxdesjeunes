import SmartLink from "../components/content/SmartLink.jsx";
import Icon from "../components/ui/Icon.jsx";
import SectionHead from "./SectionHead.jsx";

/* Bloc « Liens vers d'autres pages » : cartes cliquables (image ou icône) */
export default function PageLinks({ data }) {
  const items = data.items ?? [];
  return (
    <section className="section section--mist">
      <div className="container">
        <SectionHead eyebrow={data.eyebrow} title={data.title} />
        <ul className="link-cards">
          {items.map((l, i) => (
            <li key={i}>
              <article className="link-card">
                {l.image ? (
                  <img src={l.image} alt="" loading="lazy" className="link-card__image" />
                ) : (
                  l.icon && (
                    <span className="policy-card__icon link-card__icon" aria-hidden="true">
                      <Icon name={l.icon} size={26} />
                    </span>
                  )
                )}
                <div className="link-card__body">
                  <h3 className="link-card__title">
                    <SmartLink path={l.path ?? ""}>{l.title}</SmartLink>
                  </h3>
                  {l.text && <p>{l.text}</p>}
                </div>
                <Icon name="arrow" size={18} className="link-card__arrow" />
              </article>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
