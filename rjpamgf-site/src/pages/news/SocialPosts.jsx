import { useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { SOCIAL_REFRESH_MS } from "../../data/networks.js";
import { useSettings } from "../../components/layout/SettingsContext.jsx";
import SitePage from "../../components/content/SitePage.jsx";
import Pills from "../../components/content/Pills.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import SocialPostCard from "../../components/cards/SocialPostCard.jsx";
import { NETWORK_LABEL } from "../../data/networks.js";
import { SocialLinks } from "../../blocks/SocialFeed.jsx";

export default function SocialPosts() {
  const { t } = useTranslation();
  const settings = useSettings();
  const [params, setParams] = useSearchParams();
  const { data: posts, error, loading, retry } = useApi("/social-posts?perNetwork=10&limit=40", { refreshMs: SOCIAL_REFRESH_MS });

  // Pastilles : uniquement les réseaux présents dans les publications
  const networks = [...new Set((posts ?? []).map((p) => p.network))];
  const wanted = params.get("reseau") || "";
  const network = networks.includes(wanted) ? wanted : "";
  const shown = network ? posts.filter((p) => p.network === network) : posts;
  const urlOf = (net) => settings?.socials?.find((s) => s.network === net)?.url;

  function choose(value) {
    setParams(value ? { reseau: value } : {}, { replace: true, preventScrollReset: true });
  }

  return (
    <SitePage
      slug="reseaux-sociaux"
      crumbs={[{ label: t("nav.news"), to: "actualites" }]}
      heroChildren={
        settings?.socials?.length > 0 && (
          <div className="page-hero__socials">
            <p>{t("footer.follow")}</p>
            <SocialLinks socials={settings.socials} />
          </div>
        )
      }
    >

      <section className="section section--mist listing">
        <div className="container">
          {networks.length > 1 && (
            <div className="filters">
              <Pills
                label={t("socialPage.filter")}
                value={network}
                onChange={choose}
                options={[{ value: "", label: t("socialPage.all") }, ...networks.map((n) => ({ value: n, label: NETWORK_LABEL[n] || n }))]}
              />
            </div>
          )}

          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="post" count={6} />
          ) : shown.length === 0 ? (
            <EmptyState text={t("socialPage.empty")} />
          ) : (
            <div className="social__grid">
              {shown.map((p) => (
                <SocialPostCard key={p.id} post={p} fallbackUrl={urlOf(p.network)} />
              ))}
            </div>
          )}
        </div>
      </section>
    </SitePage>
  );
}
