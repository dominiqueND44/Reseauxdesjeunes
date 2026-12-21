import SectionHead from "./SectionHead.jsx";

/* Bloc « Étapes numérotées » */
export default function Steps({ data }) {
  const items = data.items ?? [];
  return (
    <section className="section">
      <div className="container">
        <SectionHead eyebrow={data.eyebrow} title={data.title} />
        <ol className="help-steps">
          {items.map((s, i) => (
            <li key={i} className="value-card">
              <span className="value-card__num" aria-hidden="true">
                {String(i + 1).padStart(2, "0")}
              </span>
              <h3>{s.title}</h3>
              {s.text && <p>{s.text}</p>}
            </li>
          ))}
        </ol>
      </div>
    </section>
  );
}
