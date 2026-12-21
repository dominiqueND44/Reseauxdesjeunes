import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useHref, useLang } from "../../hooks/useLang.js";
import { formatDate, formatDateRange, parseDate } from "../../utils/format.js";
import Icon from "../ui/Icon.jsx";

/* Carte d'un événement de l'agenda : pastille de date, titre, lieu, horaire */
export default function EventCard({ item: e, headingLevel = 2 }) {
  const { t } = useTranslation();
  const href = useHref();
  const lang = useLang();
  const H = `h${headingLevel}`;
  const start = parseDate(e.startDate);

  return (
    <article className={`event-card event-card--${e.tone || "green"}`}>
      <p className="event-card__date" aria-hidden="true">
        <strong>{start?.getDate()}</strong>
        <span>{formatDate(e.startDate, lang, { month: "short" })}</span>
        <small>{start?.getFullYear()}</small>
      </p>
      <div className="event-card__body">
        <H className="event-card__title">
          <Link to={href(`actualites/agenda/${e.slug}`)}>{e.title}</Link>
        </H>
        <ul className="event-card__meta">
          <li>
            <Icon name="calendar" size={15} />
            <span className="sr-only">{t("events.date")} : </span>
            <time dateTime={e.startDate}>{formatDateRange(e.startDate, e.endDate, lang)}</time>
          </li>
          {e.time && (
            <li>
              <Icon name="clock" size={15} />
              <span className="sr-only">{t("events.time")} : </span>
              {e.time}
            </li>
          )}
          {(e.place || e.region) && (
            <li>
              <Icon name="pin" size={15} />
              <span className="sr-only">{t("events.place")} : </span>
              {[e.place, e.region?.name].filter((v, i, a) => v && a.indexOf(v) === i).join(", ")}
            </li>
          )}
        </ul>
        {e.summary && <p className="event-card__summary">{e.summary}</p>}
      </div>
    </article>
  );
}
