import RichText from "../components/content/RichText.jsx";
import Avatar from "../components/cards/Avatar.jsx";

/* Bloc « Citation » : texte mis en avant, avec le nom, la fonction et la photo de la personne */
export default function Quote({ data }) {
  return (
    <section className="section section--mist quote-block">
      <div className="container quote-block__inner">
        {data.eyebrow && <p className="eyebrow">{data.eyebrow}</p>}
        <figure>
          <blockquote>
            <RichText text={data.quote} className="quote-block__text" />
          </blockquote>
          <figcaption className="quote-block__author">
            <Avatar name={data.name} photo={data.photo} size="md" />
            <span>
              <strong>{data.name}</strong>
              {data.role && <span>{data.role}</span>}
            </span>
          </figcaption>
        </figure>
      </div>
    </section>
  );
}
