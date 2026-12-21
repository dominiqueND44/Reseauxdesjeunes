import { useTranslation } from "react-i18next";
import logo from "../../assets/logo.png";
import Icon from "../ui/Icon.jsx";
import SmartLink from "../content/SmartLink.jsx";
import { useSettings } from "./SettingsContext.jsx";

/* Année de la mention par défaut, calculée une fois au chargement */
const YEAR = new Date().getFullYear();

/*
 * Pied de page, modifiable en entier dans l'administration (Réglages > Pied de page, GET /settings -> footer) :
 * phrase et bouton du bandeau, logo, présentation, titres des colonnes, liens rapides,
 * encart « Besoin d'aide ? », mention et liens du bas. Coordonnées et réseaux : groupes contact et socials.
 * Une valeur null masque l'élément ; une clé absente (ancienne API) reprend le libellé d'interface.
 * Les liens acceptent une adresse du site (sans langue) ou un lien complet.
 */
export default function Footer() {
  const settings = useSettings();
  const { t } = useTranslation();
  const f = settings?.footer ?? {};
  const contact = settings?.contact;
  const has = (key) => Object.prototype.hasOwnProperty.call(f, key);

  // Valeur saisie dans le back-office, sinon libellé d'interface si la clé n'existe pas encore
  const text = (key, fallback) => (has(key) ? f[key] : fallback);
  const menuLinks = (settings?.menu ?? []).filter((m) => m.path).map((m) => ({ label: m.label, path: m.path }));
  const links = f.links?.length ? f.links : menuLinks;
  const ctaButton = has("ctaButton") ? f.ctaButton : { label: t("engage"), path: "s-engager" };
  const help = has("help") ? f.help : { label: t("footer.help"), path: "besoin-d-aide" };
  const legalLinks = has("legalLinks")
    ? f.legalLinks
    : [
        { label: t("footer.legal"), path: "mentions-legales" },
        { label: t("footer.privacy"), path: "confidentialite" },
        { label: t("footer.cookies"), path: "cookies" },
        { label: t("footer.terms"), path: "conditions-utilisation" },
      ];
  const linksTitle = text("linksTitle", t("footer.quickLinks"));
  const contactTitle = text("contactTitle", t("footer.contact"));
  const followTitle = text("followTitle", t("footer.follow"));
  const ctaTitle = f.ctaTitle || settings?.site?.slogan;

  return (
    <footer className="site-footer">
      {(ctaTitle || ctaButton) && (
        <div className="container site-footer__cta">
          {ctaTitle && <p className="site-footer__slogan">{ctaTitle}</p>}
          {ctaButton && (
            <SmartLink path={ctaButton.path} className="btn btn--yellow">
              {ctaButton.label}
              <Icon name="arrow" size={18} />
            </SmartLink>
          )}
        </div>
      )}

      <div className="container site-footer__grid">
        <div className="site-footer__about">
          <span className="site-footer__logo">
            <img src={f.logo || logo} alt={settings?.site?.name || "RJPAMGF/ME"} width="150" height="95" />
          </span>
          {f.about && <p>{f.about}</p>}
        </div>

        {links.length > 0 && (
          <div>
            {linksTitle && <h2 className="site-footer__title">{linksTitle}</h2>}
            <ul className="site-footer__links">
              {links.map((l, i) => (
                <li key={`${l.path}-${i}`}>
                  <SmartLink path={l.path}>{l.label}</SmartLink>
                </li>
              ))}
            </ul>
          </div>
        )}

        <div>
          {contactTitle && <h2 className="site-footer__title">{contactTitle}</h2>}
          {contact && (
            <ul className="site-footer__contact">
              {contact.address && (
                <li>
                  <Icon name="pin" size={18} />
                  <span>{contact.address}</span>
                </li>
              )}
              {contact.phone && (
                <li>
                  <Icon name="phone" size={18} />
                  <a href={`tel:${contact.phone.replace(/\s/g, "")}`}>{contact.phone}</a>
                </li>
              )}
              {contact.email && (
                <li>
                  <Icon name="mail" size={18} />
                  <a href={`mailto:${contact.email}`}>{contact.email}</a>
                </li>
              )}
            </ul>
          )}
        </div>

        <div>
          {followTitle && settings?.socials?.length > 0 && <h2 className="site-footer__title">{followTitle}</h2>}
          {settings?.socials?.length > 0 && (
            <ul className="socials">
              {settings.socials.map((s) => (
                <li key={s.network}>
                  <a href={s.url} target="_blank" rel="noopener noreferrer" aria-label={s.label} className={`socials__link socials__link--${s.network}`}>
                    <Icon name={s.network} size={18} />
                  </a>
                </li>
              ))}
            </ul>
          )}
          {help && (
            <SmartLink path={help.path} className="site-footer__help">
              <span className="site-footer__help-icon">
                <Icon name="shield" size={22} />
              </span>
              <strong>{help.label}</strong>
            </SmartLink>
          )}
        </div>
      </div>

      <div className="site-footer__bottom">
        <div className="container site-footer__bottom-inner">
          <p>{text("copyright", `© ${YEAR} RJPAMGF/ME. ${t("footer.rights")}`)}</p>
          {legalLinks?.length > 0 && (
            <ul>
              {legalLinks.map((l, i) => (
                <li key={`${l.path}-${i}`}>
                  <SmartLink path={l.path}>{l.label}</SmartLink>
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
      <div className="tricolor" aria-hidden="true">
        <span />
        <span />
        <span />
      </div>
    </footer>
  );
}
