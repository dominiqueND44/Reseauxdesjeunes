import geo from "../../assets/senegal-regions.json";

/*
 * Décor des bandeaux de pages sans photo : carte des 14 régions en filigrane à droite,
 * points des régions en jaune, trame de points et halo doux. Purement décoratif.
 */
export default function HeroDecor() {
  return (
    <div className="page-hero__decor" aria-hidden="true">
      <span className="page-hero__dots" />
      <span className="page-hero__halo" />
      <svg viewBox={geo.viewBox} className="page-hero__map" focusable="false">
        {geo.regions.map((r) => (
          <path key={r.slug} d={r.d} className="page-hero__region" />
        ))}
        {geo.regions.map((r) => (
          <circle key={r.slug} cx={r.cx} cy={r.cy} r="6" className="page-hero__pin" />
        ))}
      </svg>
    </div>
  );
}
