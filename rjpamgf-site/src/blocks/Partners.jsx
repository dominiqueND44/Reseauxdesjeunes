import { useApi } from "../hooks/useApi.js";

/* Bandeau défilant des partenaires.
   La liste est doublée pour un défilement continu ; la copie est masquée aux lecteurs d'écran. */
function PartnerList({ items, hidden = false }) {
  return (
    <ul className="marquee__track" aria-hidden={hidden || undefined}>
      {items.map((p) => {
        const content = p.logo ? <img src={p.logo} alt={hidden ? "" : p.name} loading="lazy" /> : <span className="partners__name">{p.name}</span>;
        return (
          <li key={p.name} className="partners__item">
            {p.url ? (
              <a href={p.url} target="_blank" rel="noopener noreferrer" title={p.name} tabIndex={hidden ? -1 : undefined}>
                {content}
              </a>
            ) : (
              content
            )}
          </li>
        );
      })}
    </ul>
  );
}

export default function Partners({ data }) {
  const { data: items } = useApi("/partners");
  return (
    <section className="partners" aria-labelledby="partners-title">
      <div className="container partners__inner">
        <div className="partners__head">
          {data.eyebrow && <p className="eyebrow">{data.eyebrow}</p>}
          <h2 id="partners-title">{data.title}</h2>
        </div>
        {items?.length > 0 && (
          <div className="marquee">
            <PartnerList items={items} />
            <PartnerList items={items} hidden />
          </div>
        )}
      </div>
    </section>
  );
}
