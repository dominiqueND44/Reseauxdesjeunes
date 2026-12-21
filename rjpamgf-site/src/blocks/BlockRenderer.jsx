import Hero from "./Hero.jsx";
import Values from "./Values.jsx";
import KeyFigures from "./KeyFigures.jsx";
import LatestNews from "./LatestNews.jsx";
import Domains from "./Domains.jsx";
import FeaturedProjects from "./FeaturedProjects.jsx";
import SenegalMap from "./SenegalMap.jsx";
import President from "./President.jsx";
import SocialFeed from "./SocialFeed.jsx";
import { isHiddenBlock } from "../config/features.js";
import Partners from "./Partners.jsx";
import ProjectIdea from "./ProjectIdea.jsx";
import Newsletter from "./Newsletter.jsx";
import TextImage from "./TextImage.jsx";
import Timeline from "./Timeline.jsx";
import Gallery from "./Gallery.jsx";
import RichTextBlock from "./RichTextBlock.jsx";
import Quote from "./Quote.jsx";
import Cta from "./Cta.jsx";
import Steps from "./Steps.jsx";
import Helplines from "./Helplines.jsx";
import Faq from "./Faq.jsx";
import DocumentsBlock from "./DocumentsBlock.jsx";
import VideoBlock from "./VideoBlock.jsx";
import PageLinks from "./PageLinks.jsx";

/* Correspondance type de bloc (back-office) -> composant React */
const BLOCKS = {
  hero: Hero,
  values: Values,
  key_figures: KeyFigures,
  latest_news: LatestNews,
  domains: Domains,
  featured_projects: FeaturedProjects,
  map: SenegalMap,
  president: President,
  social_feed: SocialFeed,
  partners: Partners,
  project_idea: ProjectIdea,
  newsletter: Newsletter,
  text_image: TextImage,
  timeline: Timeline,
  gallery: Gallery,
  rich_text: RichTextBlock,
  quote: Quote,
  cta: Cta,
  steps: Steps,
  helplines: Helplines,
  faq: Faq,
  documents: DocumentsBlock,
  video: VideoBlock,
  page_links: PageLinks,
};

/* Opacité de l'image d'arrière-plan : 5 à 100 %, 20 % par défaut */
function bgOpacity(value) {
  const n = Number(value);
  return Number.isFinite(n) && n > 0 ? Math.min(Math.max(n, 5), 100) / 100 : 0.2;
}

/* blockProps : réglages propres à une page, par type (ex. { project_idea: { showContact: false } }) ;
   un type inconnu n'affiche rien.
   Chaque bloc peut avoir une image d'arrière-plan (data.backgroundImage) en transparence
   (data.backgroundOpacity, en %), réglée dans le back-office. */
export default function BlockRenderer({ blocks = [], blockProps = {} }) {
  return blocks
    // Blocs masqués dans le back-office, ou désactivés sur tout le site (src/config/features.js)
    .filter((b) => b.visible !== false && !isHiddenBlock(b.type))
    .map((b) => {
      const Component = BLOCKS[b.type];
      if (!Component) {
        if (import.meta.env.DEV) console.warn(`Bloc inconnu : ${b.type}`);
        return null;
      }
      const data = b.data ?? {};
      const block = <Component key={b.id} data={data} {...(blockProps[b.type] ?? {})} />;
      if (!data.backgroundImage) return block;
      return (
        <div
          key={b.id}
          className="block-bg"
          style={{
            "--block-bg": `url("${String(data.backgroundImage).replace(/"/g, "%22")}")`,
            "--block-bg-opacity": bgOpacity(data.backgroundOpacity),
          }}
        >
          {block}
        </div>
      );
    });
}
