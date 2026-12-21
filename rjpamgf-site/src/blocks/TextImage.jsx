import { useReveal } from "../hooks/useReveal.js";
import RichText from "../components/content/RichText.jsx";
import Cover from "../components/cards/Cover.jsx";

/* Bloc « texte + photo » : présentation du Réseau, mission, approche...
   reverse : photo à gauche. Sans photo, visuel provisoire vert. */
export default function TextImage({ data }) {
  const ref = useReveal();
  return (
    <section className={`section text-image ${data.reverse ? "text-image--reverse" : ""}`}>
      <div className="container text-image__grid reveal" ref={ref}>
        <div className="text-image__body">
          {data.eyebrow && <p className="eyebrow">{data.eyebrow}</p>}
          {data.title && <h2>{data.title}</h2>}
          <RichText text={data.text} />
        </div>
        <div className="text-image__media">
          <Cover image={data.image} alt={data.imageAlt || ""} tone={data.tone || "green"} />
          <span className="text-image__frame" aria-hidden="true" />
        </div>
      </div>
    </section>
  );
}
