import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useSeo } from "../../hooks/useSeo.js";
import BlockRenderer from "../../blocks/BlockRenderer.jsx";
import PageHero from "./PageHero.jsx";
import { ErrorState } from "./StatusMessage.jsx";
import NotFound from "../../pages/NotFound.jsx";

/*
 * Page du site gérée dans l'administration (GET /pages/{slug} ou /pages?path=) :
 * bandeau (surtitre, titre, texte, image) et référencement venus de l'API,
 * puis le contenu propre à la page (children : liste d'actualités, de projets...), puis les blocs.
 * - slug : page prévue par le site ; path : page créée dans l'administration (route attrape-tout).
 * - crumbs : fil d'Ariane avant la page courante ; heroChildren : boutons sous le titre.
 * - blocksFirst : blocs avant le contenu (ex. carte avant la liste des régions).
 * - blockProps : réglages par type de bloc (voir BlockRenderer).
 * Page inconnue ou masquée (404) : page « introuvable ».
 */
export default function SitePage({ slug, path, crumbs = [], heroChildren = null, children = null, blocksFirst = false, blockProps }) {
  const { t } = useTranslation();
  const endpoint = slug ? `/pages/${slug}` : `/pages?path=${encodeURIComponent(path ?? "")}`;
  const { data: page, error, retry } = useApi(endpoint);
  const hero = page?.hero;

  useSeo(error?.status === 404 ? null : { title: page?.seo?.title, description: page?.seo?.description, image: page?.seo?.image });

  if (error?.status === 404) return <NotFound />;

  const blocks = page?.blocks?.length ? <BlockRenderer blocks={page.blocks} blockProps={blockProps} /> : null;

  return (
    <>
      <PageHero
        crumbs={[...crumbs, { label: hero?.title }]}
        eyebrow={hero?.eyebrow}
        title={error ? t("status.errorTitle") : hero?.title}
        text={hero?.text}
        image={page ? (hero?.image ?? null) : undefined}
      >
        {heroChildren}
      </PageHero>
      {error && (
        <section className="section">
          <div className="container">
            <ErrorState error={error} onRetry={retry} />
          </div>
        </section>
      )}
      {blocksFirst && blocks}
      {children}
      {!blocksFirst && blocks}
    </>
  );
}
