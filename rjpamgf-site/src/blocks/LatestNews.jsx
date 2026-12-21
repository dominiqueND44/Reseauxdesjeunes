import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../hooks/useApi.js";
import { useHref } from "../hooks/useLang.js";
import { useReveal } from "../hooks/useReveal.js";
import Icon from "../components/ui/Icon.jsx";
import NewsCard from "../components/cards/NewsCard.jsx";
import SectionHead from "./SectionHead.jsx";

export default function LatestNews({ data }) {
  const { data: items } = useApi(`/news?limit=${data.limit || 3}`);
  const href = useHref();
  const { t } = useTranslation();
  const ref = useReveal();

  return (
    <section className="section section--mist news">
      <div className="container">
        <SectionHead
          eyebrow={data.eyebrow}
          title={data.title}
          text={data.text}
          action={
            <Link to={href("actualites")} className="btn btn--outline btn--sm">
              {t("seeAll")} <Icon name="arrow" size={16} />
            </Link>
          }
        />
        <div className="news-grid reveal" ref={ref}>
          {items?.map((n) => (
            <NewsCard key={n.slug} item={n} />
          ))}
        </div>
      </div>
    </section>
  );
}
