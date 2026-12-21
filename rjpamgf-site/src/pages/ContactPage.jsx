import { useTranslation } from "react-i18next";
import { useSettings } from "../components/layout/SettingsContext.jsx";
import SitePage from "../components/content/SitePage.jsx";
import { SkeletonGrid } from "../components/content/Skeleton.jsx";
import Icon from "../components/ui/Icon.jsx";
import { SocialLinks } from "../blocks/SocialFeed.jsx";

export default function ContactPage() {
  const { t } = useTranslation();
  const settings = useSettings();
  const c = settings?.contact;
  const cards = c
    ? [
        c.address && { icon: "pin", label: t("contactPage.address"), value: c.address },
        c.phone && { icon: "phone", label: t("contactPage.phone"), value: c.phone, href: `tel:${c.phone.replace(/\s/g, "")}` },
        c.email && { icon: "mail", label: t("contactPage.email"), value: c.email, href: `mailto:${c.email}` },
      ].filter(Boolean)
    : [];

  return (
    // Le formulaire est un bloc « Une idée de projet ? » de la page (textes gérés dans le back-office)
    <SitePage
      slug="contact"
      blockProps={{ project_idea: { showContact: false } }}
      heroChildren={
        c?.whatsapp && (
          <a href={`https://wa.me/${c.whatsapp}`} target="_blank" rel="noopener noreferrer" className="btn btn--yellow">
            <Icon name="whatsapp" size={20} />
            {t("contactPage.whatsapp")}
            <span className="sr-only"> ({t("newWindow")})</span>
          </a>
        )
      }
    >

      <section className="section section--mist" aria-labelledby="contact-details">
        <div className="container">
          <h2 id="contact-details" className="sr-only">
            {t("contactPage.details")}
          </h2>
          {!settings ? (
            <SkeletonGrid variant="domain" count={3} />
          ) : (
            <ul className="contact-cards">
              {cards.map((card) => (
                <li key={card.icon} className="contact-card">
                  <span className="contact-card__icon" aria-hidden="true">
                    <Icon name={card.icon} size={24} />
                  </span>
                  <p className="contact-card__label">{card.label}</p>
                  {card.href ? (
                    <a href={card.href} className="contact-card__value">
                      {card.value}
                    </a>
                  ) : (
                    <p className="contact-card__value">{card.value}</p>
                  )}
                </li>
              ))}
              {c?.whatsapp && (
                <li className="contact-card contact-card--whatsapp">
                  <span className="contact-card__icon" aria-hidden="true">
                    <Icon name="whatsapp" size={24} />
                  </span>
                  <p className="contact-card__label">WhatsApp</p>
                  <a href={`https://wa.me/${c.whatsapp}`} target="_blank" rel="noopener noreferrer" className="btn btn--green btn--sm">
                    {t("contactPage.whatsapp")}
                    <span className="sr-only"> ({t("newWindow")})</span>
                  </a>
                </li>
              )}
            </ul>
          )}
          {settings?.socials?.length > 0 && (
            <div className="contact-socials">
              <p>{t("footer.follow")}</p>
              <SocialLinks socials={settings.socials} />
            </div>
          )}
        </div>
      </section>
    </SitePage>
  );
}
