import { Fragment } from "react";
import { Link } from "react-router-dom";
import { useHref } from "../../hooks/useLang.js";

/*
 * Domaine d'intervention, comme sur le site actuel du Réseau : une case blanche dans un cadre gris clair,
 * titre centré en capitales fines (Inter), sans icône ni numéro.
 * Le titre est découpé en mots : ils montent un à un quand la grille apparaît (classe is-visible).
 */
export default function DomainCard({ item: d, index }) {
  const href = useHref();
  const words = String(d.title ?? "").split(/\s+/).filter(Boolean);
  return (
    <Link to={href(`nos-actions/domaines/${d.slug}`)} className="domain">
      <span className="domain__title">
        {words.map((w, i) => (
          <Fragment key={i}>
            <span className="domain__w" style={{ "--d": Math.min(index * 50 + i * 40, 800) }}>
              <span>{w}</span>
            </span>
            {i < words.length - 1 && " "}
          </Fragment>
        ))}
      </span>
    </Link>
  );
}
