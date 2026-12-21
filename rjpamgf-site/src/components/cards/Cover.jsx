/* Visuel de l'article ou du projet ; visuel de remplacement (couleur « tone ») tant qu'il n'y a pas de photo */
export default function Cover({ image, alt = "", tone = "green", label, eager = false }) {
  if (image) return <img src={image} alt={alt} loading={eager ? "eager" : "lazy"} className="cover" />;
  return (
    <div className={`cover cover--placeholder cover--${tone || "green"}`} aria-hidden="true">
      {label && <span className="cover__label">{label}</span>}
    </div>
  );
}
