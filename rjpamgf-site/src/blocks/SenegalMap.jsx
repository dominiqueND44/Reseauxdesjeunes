import { useMemo, useState } from "react";
import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import geo from "../assets/senegal-regions.json";
import { useApi } from "../hooks/useApi.js";
import { useHref } from "../hooks/useLang.js";
import Icon from "../components/ui/Icon.jsx";
import SectionHead from "./SectionHead.jsx";
import { REGION_NAMES as NAMES } from "../data/regions.js";

/* Frontières : geoBoundaries (CC BY 4.0), simplifiées pour le web */
const LABEL_OFFSET = { dakar: [-34, -6], diourbel: [0, 2], thies: [-6, 4] };

export default function SenegalMap({ data, large = false }) {
  const { data: regions } = useApi("/regions");
  const href = useHref();
  const { t } = useTranslation();
  const [active, setActive] = useState("dakar");

  const info = useMemo(() => regions?.find((r) => r.slug === active), [regions, active]);

  return (
    <section className={`section map-section ${large ? "map-section--large" : ""}`}>
      <div className="container map-section__grid">
        <div>
          <SectionHead eyebrow={data.eyebrow} title={data.title} text={data.text} />
          <p className="map-section__hint">{t("map.hint")}</p>

          <label className="map-section__select">
            <span className="sr-only">{t("map.choose")}</span>
            <select value={active} onChange={(e) => setActive(e.target.value)}>
              {geo.regions
                .map((r) => r.slug)
                .sort()
                .map((s) => (
                  <option key={s} value={s}>
                    {NAMES[s]}
                  </option>
                ))}
            </select>
          </label>

          <div className="region-card" aria-live="polite">
            <p className="region-card__eyebrow">{t("map.choose")}</p>
            <h3>{NAMES[active]}</h3>
            <dl>
              <div>
                <dt>{t("focalPoint")}</dt>
                <dd>{info?.focalPoint || t("toProvide")}</dd>
              </div>
              <div>
                <dt>{t("projectsLabel")}</dt>
                <dd>{info?.projectsCount ?? 0}</dd>
              </div>
            </dl>
            <Link to={href(`le-reseau/presence-nationale/${active}`)} className="link-arrow">
              {t("seeRegion")} <Icon name="arrow" size={18} />
            </Link>
          </div>
        </div>

        <div className="map">
          <svg viewBox={geo.viewBox} role="group" aria-label={data.title}>
            {geo.regions.map((r) => (
              <path
                key={r.slug}
                d={r.d}
                className={`map__region ${active === r.slug ? "is-active" : ""} ${r.slug === "dakar" ? "map__region--dakar" : ""}`}
                tabIndex={0}
                role="button"
                aria-label={NAMES[r.slug]}
                aria-pressed={active === r.slug}
                onClick={() => setActive(r.slug)}
                onKeyDown={(e) => (e.key === "Enter" || e.key === " ") && (e.preventDefault(), setActive(r.slug))}
              />
            ))}
            {geo.regions.map((r) => {
              const [dx, dy] = LABEL_OFFSET[r.slug] || [0, 0];
              return (
                <text key={r.slug} x={r.cx + dx} y={r.cy + dy} className={`map__label ${active === r.slug ? "is-active" : ""}`} aria-hidden="true">
                  {NAMES[r.slug]}
                </text>
              );
            })}
          </svg>
        </div>
      </div>
    </section>
  );
}
