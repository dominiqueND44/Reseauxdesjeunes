import { useTranslation } from "react-i18next";

/* Blocs gris animés affichés pendant le chargement */
function Busy({ className, children }) {
  const { t } = useTranslation();
  return (
    <div className={className} aria-busy="true">
      <span className="sr-only" role="status">
        {t("status.loading")}
      </span>
      {children}
    </div>
  );
}

const Line = ({ w }) => <span className="skeleton skeleton--line" style={w ? { width: w } : undefined} />;

/* variant : news | project | domain | post | partner | region */
export function SkeletonGrid({ count = 6, variant = "news" }) {
  const media = variant !== "domain" && variant !== "region";
  return (
    <Busy className={`skeleton-grid skeleton-grid--${variant}`}>
      {Array.from({ length: count }, (_, i) => (
        <div key={i} className={`skeleton-card skeleton-card--${variant}`} aria-hidden="true">
          {media && <span className="skeleton skeleton--media" />}
          <div className="skeleton-card__body">
            <Line w="40%" />
            <Line w="90%" />
            {variant !== "domain" && variant !== "partner" && <Line w="70%" />}
          </div>
        </div>
      ))}
    </Busy>
  );
}

export function SkeletonText({ lines = 6 }) {
  return (
    <Busy className="skeleton-text">
      {Array.from({ length: lines }, (_, i) => (
        <Line key={i} w={i % 4 === 3 ? "60%" : undefined} />
      ))}
    </Busy>
  );
}
