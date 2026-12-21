import SectionHead from "./SectionHead.jsx";

/* Bloc « historique » : grandes étapes du Réseau */
export default function Timeline({ data }) {
  return (
    <section className="section section--mist timeline-section">
      <div className="container">
        <SectionHead eyebrow={data.eyebrow} title={data.title} />
        <ol className="timeline">
          {data.items?.map((item, i) => (
            <li key={i} className="timeline__item">
              <span className="timeline__year">{item.year}</span>
              <div className="timeline__body">
                <h3>{item.title}</h3>
                {item.text && <p>{item.text}</p>}
              </div>
            </li>
          ))}
        </ol>
      </div>
    </section>
  );
}
