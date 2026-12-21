import { useTranslation } from "react-i18next";
import { useLang } from "../../hooks/useLang.js";
import { formatDate, formatRelative } from "../../utils/format.js";
import { NETWORK_LABEL } from "../../data/networks.js";
import Icon from "../ui/Icon.jsx";

/*
 * Publication d'un réseau social, récupérée automatiquement par l'API.
 * publishedAt (date-heure) -> « il y a 2 heures » ; sinon date du jour de publication.
 * mediaType « video » -> pastille de lecture sur l'image.
 * fallbackUrl = page du Réseau sur ce réseau social.
 */
export default function SocialPostCard({ post: p, fallbackUrl }) {
  const lang = useLang();
  const { t } = useTranslation();
  const url = p.url || fallbackUrl;
  const when = p.publishedAt || p.date;
  const label = p.publishedAt ? formatRelative(p.publishedAt, lang) : formatDate(p.date, lang);

  const content = (
    <>
      {p.image ? (
        <div className="post__media post__media--photo">
          <img src={p.image} alt="" loading="lazy" />
          {p.mediaType === "video" && (
            <span className="post__play" aria-hidden="true">
              <Icon name="play" size={22} />
            </span>
          )}
        </div>
      ) : (
        <div className={`post__media cover--placeholder cover--${p.tone || "green"}`} aria-hidden="true">
          <Icon name={p.network} size={40} />
        </div>
      )}
      <div className="post__body">
        <p className="post__network">
          <Icon name={p.network} size={16} /> {NETWORK_LABEL[p.network] || p.network}
          {when && (
            <time dateTime={when} title={p.publishedAt ? new Date(p.publishedAt).toLocaleString(lang === "en" ? "en-GB" : "fr-FR") : undefined}>
              {label}
            </time>
          )}
        </p>
        {p.text && <p className="post__text">{p.text}</p>}
      </div>
    </>
  );
  if (!url) return <div className={`post post--${p.network}`}>{content}</div>;
  return (
    <a href={url} target="_blank" rel="noopener noreferrer" className={`post post--${p.network}`}>
      {content}
      <span className="sr-only">
        ({t("socialPage.openOn", { network: NETWORK_LABEL[p.network] || p.network })}, {t("newWindow")})
      </span>
    </a>
  );
}
