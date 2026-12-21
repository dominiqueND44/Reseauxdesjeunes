import { useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import SitePage from "../../components/content/SitePage.jsx";
import Pills from "../../components/content/Pills.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import DocumentCard from "../../components/cards/DocumentCard.jsx";
import { DOCUMENT_TYPES } from "../../data/documents.js";

export default function DocumentsPage() {
  const { t } = useTranslation();
  const [params, setParams] = useSearchParams();
  const type = DOCUMENT_TYPES.includes(params.get("type")) ? params.get("type") : "";
  const { data: items, error, loading, retry } = useApi(`/documents?limit=200${type ? `&type=${type}` : ""}`);

  return (
    <SitePage slug="documents" crumbs={[{ label: t("nav.resources") }]}>
      <section className="section section--mist listing">
        <div className="container">
          <div className="filters">
            <Pills
              label={t("documents.filter")}
              value={type}
              onChange={(v) => setParams(v ? { type: v } : {}, { replace: true, preventScrollReset: true })}
              options={[{ value: "", label: t("documents.all") }, ...DOCUMENT_TYPES.map((k) => ({ value: k, label: t(`documents.types.${k}`) }))]}
            />
          </div>
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="domain" count={4} />
          ) : items.length === 0 ? (
            <EmptyState text={type ? t("documents.emptyType") : t("documents.empty")} />
          ) : (
            <ul className="doc-list">
              {items.map((d) => (
                <li key={d.slug}>
                  <DocumentCard doc={d} />
                </li>
              ))}
            </ul>
          )}
        </div>
      </section>
    </SitePage>
  );
}
