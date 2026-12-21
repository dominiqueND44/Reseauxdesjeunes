/* Bloc « Numéros d'urgence » : numéros gratuits cliquables (appel direct sur téléphone) */
export default function Helplines({ data }) {
  const items = data.items ?? [];
  return (
    <section className="section">
      <div className="container">
        <div className="help-urgent">
          {data.title && <h2>{data.title}</h2>}
          {data.text && <p>{data.text}</p>}
          <ul className="help-numbers">
            {items.map((n, i) => (
              <li key={`${n.number}-${i}`}>
                <a href={`tel:${String(n.number).replace(/\s/g, "")}`} className="help-number">
                  <strong>{n.number}</strong>
                  <span>{n.label}</span>
                </a>
              </li>
            ))}
          </ul>
        </div>
      </div>
    </section>
  );
}
