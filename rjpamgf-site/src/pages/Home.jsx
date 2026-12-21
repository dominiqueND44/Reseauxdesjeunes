import { useApi } from "../hooks/useApi.js";
import { useSeo } from "../hooks/useSeo.js";
import BlockRenderer from "../blocks/BlockRenderer.jsx";
import { ErrorState } from "../components/content/StatusMessage.jsx";

export default function Home() {
  const { data: page, error, loading, retry } = useApi("/pages/accueil");

  useSeo({ title: page?.seo?.title, description: page?.seo?.description, image: page?.seo?.image });

  if (error) {
    return (
      <section className="section">
        <div className="container">
          <ErrorState error={error} onRetry={retry} />
        </div>
      </section>
    );
  }
  if (loading) return <div className="page-loading" aria-busy="true" />;
  return <BlockRenderer blocks={page?.blocks} />;
}
