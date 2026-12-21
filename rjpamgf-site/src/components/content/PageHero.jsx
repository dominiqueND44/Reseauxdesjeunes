import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useHref } from "../../hooks/useLang.js";
import { useBanner } from "../../hooks/useBanner.js";
import BannerImage from "./BannerImage.jsx";
import HeroDecor from "./HeroDecor.jsx";

/*
 * Bandeau des pages intérieures : fil d'Ariane (Accueil / rubrique / page), surtitre, titre, sous-titre.
 * crumbs : [{ label, to? }] ; le dernier élément est la page courante.
 * Si title est absent, des lignes de chargement sont affichées.
 * image : image calculée par l'API (GET /pages -> hero.image, null = pas d'image) ;
 * si elle n'est pas fournie, image de la rubrique réglée dans l'administration.
 */
export default function PageHero({ crumbs = [], eyebrow, title, text, image: pageImage, children }) {
  const { t } = useTranslation();
  const href = useHref();
  const banner = useBanner();
  const image = pageImage !== undefined ? pageImage : banner.image;
  const { opacity } = banner;
  return (
    <section className={`page-hero page-hero--compact ${image ? "page-hero--has-image" : ""}`}>
      {image ? <BannerImage image={image} opacity={opacity} /> : <HeroDecor />}
      <div className="container">
        <nav className="breadcrumb" aria-label={t("breadcrumb")}>
          <ol>
            <li>
              <Link to={href()}>{t("nav.home")}</Link>
            </li>
            {crumbs.map((c, i) => {
              const last = i === crumbs.length - 1;
              return (
                <li key={i}>
                  {c.to && !last ? (
                    <Link to={href(c.to)}>{c.label}</Link>
                  ) : (
                    <span aria-current={last ? "page" : undefined}>{c.label || "…"}</span>
                  )}
                </li>
              );
            })}
          </ol>
        </nav>
        {eyebrow && <p className="page-hero__eyebrow">{eyebrow}</p>}
        {title ? (
          <h1>{title}</h1>
        ) : (
          <div className="page-hero__loading" aria-busy="true">
            <span className="sr-only">{t("status.loading")}</span>
            <span className="skeleton skeleton--title" />
            <span className="skeleton skeleton--title skeleton--short" />
          </div>
        )}
        {text && <p className="page-hero__text">{text}</p>}
        {children}
      </div>
      <div className="tricolor page-hero__flag" aria-hidden="true">
        <span />
        <span />
        <span />
      </div>
    </section>
  );
}
