import { useReveal } from "../hooks/useReveal.js";
import Cover from "../components/cards/Cover.jsx";
import SectionHead from "./SectionHead.jsx";

/* Bloc « galerie » : photos du Réseau avec légende */
export default function Gallery({ data }) {
  const ref = useReveal();
  const items = data.items ?? [];
  return (
    <section className="section gallery-section">
      <div className="container">
        <SectionHead eyebrow={data.eyebrow} title={data.title} text={data.text} />
        <ul className="gallery reveal" ref={ref}>
          {items.map((item, i) => (
            <li key={i} className="gallery__item">
              <figure>
                <div className="gallery__media">
                  <Cover image={item.image} alt={item.caption || ""} tone={["green", "yellow", "red"][i % 3]} />
                </div>
                {item.caption && <figcaption>{item.caption}</figcaption>}
              </figure>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
