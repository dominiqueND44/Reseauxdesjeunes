import { Link } from "react-router-dom";
import { useHref, useLang } from "../../hooks/useLang.js";
import { formatDate } from "../../utils/format.js";
import Icon from "../ui/Icon.jsx";
import Cover from "./Cover.jsx";

export default function NewsCard({ item: n, headingLevel = 3 }) {
  const href = useHref();
  const lang = useLang();
  const H = `h${headingLevel}`;
  return (
    <article className="news-card">
      <Link to={href(`actualites/${n.slug}`)} className="news-card__media" tabIndex={-1} aria-hidden="true">
        <Cover image={n.image} tone={n.tone} label={n.category} />
      </Link>
      <div className="news-card__body">
        <p className="news-card__meta">
          {n.category && <span className="tag">{n.category}</span>}
          <time dateTime={n.date}>{formatDate(n.date, lang)}</time>
        </p>
        <H className="news-card__title">
          <Link to={href(`actualites/${n.slug}`)}>{n.title}</Link>
        </H>
        {n.excerpt && <p className="news-card__excerpt">{n.excerpt}</p>}
        {n.region && (
          <p className="news-card__region">
            <Icon name="pin" size={15} /> {n.region}
          </p>
        )}
      </div>
    </article>
  );
}
