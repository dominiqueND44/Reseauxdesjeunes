import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import SitePage from "../../components/content/SitePage.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import DomainCard from "../../components/cards/DomainCard.jsx";
import { useReveal } from "../../hooks/useReveal.js";

export default function DomainsPage() {
  const { t } = useTranslation();
  const { data: items, error, loading, retry } = useApi("/domains");
  // Déclenche l'animation des titres (mots qui montent) quand la grille apparaît
  const ref = useReveal();

  return (
    <SitePage slug="domaines" crumbs={[{ label: t("nav.actions") }]}>
      <section className="section domains">
        <div className="container" ref={ref}>
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="domain" count={8} />
          ) : items.length === 0 ? (
            <EmptyState text={t("domainsPage.empty")} />
          ) : (
            <ul className="domains__grid">
              {items.map((d, i) => (
                <li key={d.slug}>
                  <DomainCard item={d} index={i} />
                </li>
              ))}
            </ul>
          )}
        </div>
      </section>
    </SitePage>
  );
}
