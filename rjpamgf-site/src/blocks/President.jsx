/*
 * Mot de la présidente, mis en page comme une lettre ouverte :
 * portrait en arche à gauche (fixe pendant la lecture sur grand écran),
 * à droite le premier paragraphe en exergue, la suite du texte, puis la signature.
 * Les dernières lignes courtes sans ponctuation finale (« Avec compassion… », nom du réseau)
 * sont traitées comme la formule de fin de la lettre.
 */
function splitLetter(text = "") {
  const paragraphs = String(text)
    .split(/\r?\n\s*\r?\n/)
    .map((p) => p.replace(/\s*\r?\n\s*/g, " ").trim())
    .filter(Boolean);

  const closing = [];
  while (paragraphs.length > 1 && closing.length < 3) {
    const last = paragraphs[paragraphs.length - 1];
    if (last.length > 100 || /[.!?:;…»"]$/.test(last)) break;
    closing.unshift(paragraphs.pop());
  }
  const [lead = "", ...body] = paragraphs;
  return { lead, body, closing };
}

function Star({ className }) {
  return (
    <svg className={className} viewBox="0 0 24 24" aria-hidden="true" focusable="false">
      <path d="M12 1.8l2.9 6.6 7.2.7-5.4 4.8 1.6 7.1L12 17.3 5.7 21l1.6-7.1L1.9 9.1l7.2-.7z" fill="currentColor" />
    </svg>
  );
}

export default function President({ data }) {
  const name = data.name || "";
  const initials = name
    .split(" ")
    .filter(Boolean)
    .map((w) => w[0])
    .slice(0, 2)
    .join("");
  const { lead, body, closing } = splitLetter(data.quote);

  return (
    <section className="section section--dark president" aria-labelledby="president-title">
      <span className="president__flag" aria-hidden="true" />
      <span className="president__glyph" aria-hidden="true">
        “
      </span>

      <div className="container president__layout">
        <figure className="president__portrait">
          <div className="president__arch">
            {data.photo ? (
              <img src={data.photo} alt={name} loading="lazy" />
            ) : (
              <span className="president__initials" aria-hidden="true">
                {initials}
              </span>
            )}
          </div>
          <Star className="president__star" />
          <figcaption className="president__card">
            <strong>{name}</strong>
            {data.role && <span>{data.role}</span>}
          </figcaption>
        </figure>

        <article className="president__letter">
          <p className="eyebrow" id="president-title">
            {data.eyebrow}
          </p>

          {lead && (
            <blockquote className="president__lead">
              <p>{lead}</p>
            </blockquote>
          )}

          {body.length > 0 && (
            <div className="president__body">
              {body.map((p, i) => (
                <p key={i}>{p}</p>
              ))}
            </div>
          )}

          <footer className="president__sign">
            {closing.length > 0 && (
              <p className="president__closing">
                {closing.map((line, i) => (
                  <span key={i}>{line}</span>
                ))}
              </p>
            )}
            <p className="president__signature">
              <span className="president__signature-name">{name}</span>
              {data.role && <span className="president__signature-role">{data.role}</span>}
            </p>
          </footer>
        </article>
      </div>
    </section>
  );
}
