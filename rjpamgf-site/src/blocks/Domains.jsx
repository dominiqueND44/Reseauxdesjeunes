import { useApi } from "../hooks/useApi.js";
import { useReveal } from "../hooks/useReveal.js";
import DomainCard from "../components/cards/DomainCard.jsx";

/* « Nos domaines d'intervention » : titre encadré et grille de cases, comme sur le site actuel du Réseau */
export default function Domains({ data }) {
  const { data: items } = useApi("/domains");
  const ref = useReveal();
  return (
    <section className="section section--mist domains">
      <div className="container">
        {data.title && <h2 className="domains__title">{data.title}</h2>}
        {data.text && <p className="domains__intro">{data.text}</p>}
        <ul className={`domains__grid reveal ${items ? "" : "is-empty"}`} ref={ref}>
          {items?.map((d, i) => (
            <li key={d.slug}>
              <DomainCard item={d} index={i} />
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
