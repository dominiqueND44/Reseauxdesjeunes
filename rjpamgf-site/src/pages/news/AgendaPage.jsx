import { useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import SitePage from "../../components/content/SitePage.jsx";
import Pills from "../../components/content/Pills.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import EventCard from "../../components/cards/EventCard.jsx";

/* Agenda : événements à venir (par défaut) ou passés ; le choix est dans l'adresse (?periode=passes) */
export default function AgendaPage() {
  const { t } = useTranslation();
  const [params, setParams] = useSearchParams();
  const past = params.get("periode") === "passes";
  const { data: items, error, loading, retry } = useApi(`/events?when=${past ? "past" : "upcoming"}&limit=50`);

  return (
    <SitePage slug="agenda" crumbs={[{ label: t("nav.news"), to: "actualites" }]}>
      <section className="section section--mist listing">
        <div className="container">
          <div className="filters">
            <Pills
              label={t("events.period")}
              value={past ? "passes" : ""}
              onChange={(v) => setParams(v ? { periode: v } : {}, { replace: true, preventScrollReset: true })}
              options={[
                { value: "", label: t("events.upcoming") },
                { value: "passes", label: t("events.past") },
              ]}
            />
          </div>
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="domain" count={3} />
          ) : items.length === 0 ? (
            <EmptyState text={past ? t("events.emptyPast") : t("events.emptyUpcoming")} />
          ) : (
            <ul className="event-list">
              {items.map((e) => (
                <li key={e.slug}>
                  <EventCard item={e} />
                </li>
              ))}
            </ul>
          )}
        </div>
      </section>
    </SitePage>
  );
}
