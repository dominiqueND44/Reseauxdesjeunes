import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useHref, useLang } from "../../hooks/useLang.js";
import { formatDate } from "../../utils/format.js";
import SitePage from "../../components/content/SitePage.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import Icon from "../../components/ui/Icon.jsx";

export default function PoliciesPage() {
  const { t } = useTranslation();
  const href = useHref();
  const lang = useLang();
  const { data: items, error, loading, retry } = useApi("/policies");

  return (
    <SitePage slug="nos-politiques" crumbs={[{ label: t("nav.network") }]}>
      <section className="section section--mist">
        <div className="container">
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="domain" count={3} />
          ) : items.length === 0 ? (
            <EmptyState text={t("policies.empty")} />
          ) : (
            <ul className="policy-grid">
              {items.map((p) => (
                <li key={p.slug}>
                  <article className="policy-card">
                    <span className="policy-card__icon" aria-hidden="true">
                      <Icon name={p.icon || "book"} size={26} />
                    </span>
                    <h2 className="policy-card__title">
                      <Link to={href(`le-reseau/nos-politiques/${p.slug}`)}>{p.title}</Link>
                    </h2>
                    {p.summary && <p>{p.summary}</p>}
                    <div className="policy-card__foot">
                      {p.updatedAt && <span>{t("policies.updated", { date: formatDate(p.updatedAt, lang) })}</span>}
                      {p.file && (
                        <span className="policy-card__pdf">
                          <Icon name="book" size={15} /> PDF
                        </span>
                      )}
                    </div>
                  </article>
                </li>
              ))}
            </ul>
          )}
        </div>
      </section>
    </SitePage>
  );
}
