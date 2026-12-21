import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../hooks/useApi.js";
import { useHref } from "../hooks/useLang.js";
import { useSettings } from "../components/layout/SettingsContext.jsx";
import Icon from "../components/ui/Icon.jsx";
import SocialPostCard from "../components/cards/SocialPostCard.jsx";
import SectionHead from "./SectionHead.jsx";
import { SOCIAL_REFRESH_MS } from "../data/networks.js";

export function SocialLinks({ socials }) {
  return (
    <ul className="socials socials--dark">
      {socials?.map((s) => (
        <li key={s.network}>
          <a href={s.url} target="_blank" rel="noopener noreferrer" aria-label={s.label} className="socials__link">
            <Icon name={s.network} size={18} />
          </a>
        </li>
      ))}
    </ul>
  );
}

/* Publications récupérées automatiquement par l'API sur chaque réseau (aucune saisie dans le back-office) :
   les plus récentes de chaque réseau (perNetwork), mélangées par date. */
export default function SocialFeed({ data }) {
  const perNetwork = data.perNetwork || 2;
  const { data: posts } = useApi(`/social-posts?perNetwork=${perNetwork}&limit=${data.limit || 8}`, { refreshMs: SOCIAL_REFRESH_MS });
  const settings = useSettings();
  const href = useHref();
  const { t } = useTranslation();
  const urlOf = (net) => settings?.socials?.find((s) => s.network === net)?.url;

  return (
    <section className="section section--mist social">
      <div className="container">
        <SectionHead eyebrow={data.eyebrow} title={data.title} text={data.text} action={<SocialLinks socials={settings?.socials} />} />
        {posts?.length === 0 ? (
          <p className="social__updated">{t("socialPage.empty")}</p>
        ) : (
          <div className="social__grid">
            {posts?.map((p) => (
              <SocialPostCard key={p.id} post={p} fallbackUrl={urlOf(p.network)} />
            ))}
          </div>
        )}
        <p className="social__updated">{t("socialPage.live")}</p>
        <p className="social__more">
          <Link to={href("actualites/reseaux-sociaux")} className="link-arrow">
            {t("socialPage.seeAll")} <Icon name="arrow" size={18} />
          </Link>
        </p>
      </div>
    </section>
  );
}
