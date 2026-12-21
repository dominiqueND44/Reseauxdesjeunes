import { Link } from "react-router-dom";
import { useHref } from "../hooks/useLang.js";
import Icon from "../components/ui/Icon.jsx";
import logo from "../assets/logo.png";
import geo from "../assets/senegal-regions.json";

/* Met en valeur le mot-clé choisi dans le back-office */
function Highlighted({ title, highlight }) {
  if (!highlight || !title.includes(highlight)) return title;
  const [before, after] = title.split(highlight);
  return (
    <>
      {before}
      <span className="mark">{highlight}</span>
      {after}
    </>
  );
}

/* Visuel par défaut (sans photo) : la carte des 14 régions, chaque région « s'allume » */
function HeroMap() {
  return (
    <div className="hero-map">
      <svg viewBox={geo.viewBox} aria-hidden="true" className="hero-map__svg">
        {geo.regions.map((r, i) => (
          <path key={r.slug} d={r.d} className="hero-map__region" style={{ animationDelay: `${0.2 + i * 0.07}s` }} />
        ))}
        {geo.regions.map((r, i) => (
          <g key={r.slug} transform={`translate(${r.cx} ${r.cy})`}>
            <circle r="16" className="hero-map__pulse" style={{ animationDelay: `${(i % 5) * 0.6}s` }} />
            <circle r="5" className="hero-map__dot" />
          </g>
        ))}
      </svg>
      <div className="hero-map__logo">
        <img src={logo} alt="Logo du Réseau des Jeunes pour la Promotion de l'abandon des MGF/E" width="420" height="266" />
      </div>
    </div>
  );
}

export default function Hero({ data }) {
  const href = useHref();
  return (
    <section className="hero">
      <div className="hero__bg" aria-hidden="true">
        <span className="hero__glow hero__glow--a" />
        <span className="hero__glow hero__glow--b" />
        <span className="hero__grain" />
      </div>

      <div className="container hero__inner">
        <div className="hero__content">
          {data.eyebrow && (
            <p className="hero__eyebrow">
              <span className="hero__live" aria-hidden="true" />
              {data.eyebrow}
            </p>
          )}
          <h1 className="hero__title">
            <Highlighted title={data.title} highlight={data.highlight} />
          </h1>
          <p className="hero__text">{data.text}</p>
          <div className="hero__actions">
            {data.primary && (
              <Link to={href(data.primary.path)} className="btn btn--yellow">
                {data.primary.label}
                <Icon name="arrow" size={18} />
              </Link>
            )}
            {data.secondary && (
              <Link to={href(data.secondary.path)} className="btn btn--outline-light">
                {data.secondary.label}
              </Link>
            )}
          </div>
        </div>

        <div className="hero__visual">
          {data.image ? (
            <div className="hero__photo-frame">
              <img src={data.image} alt={data.imageAlt || ""} className="hero__photo" />
            </div>
          ) : (
            <HeroMap />
          )}
          {data.badge && (
            <div className="hero__badge">
              <strong>{data.badge.value}</strong>
              <span>{data.badge.text}</span>
            </div>
          )}
        </div>
      </div>

      <div className="hero__flag" aria-hidden="true">
        <span />
        <span />
        <span />
      </div>
    </section>
  );
}
