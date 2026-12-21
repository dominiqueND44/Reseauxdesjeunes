import { useEffect, useRef, useState } from "react";
import { useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { apiPost } from "../../api/client.js";
import { useLang } from "../../hooks/useLang.js";
import { REGION_NAMES, REGION_SLUGS } from "../../data/regions.js";
import { describeFormError } from "../../utils/formErrors.js";
import SitePage from "../../components/content/SitePage.jsx";
import Icon from "../../components/ui/Icon.jsx";

const ORGANIZATION_TYPES = ["ong", "institution", "bailleur", "entreprise", "media", "autre"];

/* Champ de formulaire avec message d'erreur relié (aria-describedby) */
function Field({ id, label, required, error, hint, children }) {
  const errId = `${id}-error`;
  const hintId = `${id}-hint`;
  const described = [hint && hintId, error && errId].filter(Boolean).join(" ") || undefined;
  return (
    <div className={`field ${error ? "field--error" : ""}`}>
      <label htmlFor={id}>
        <span>
          {label}
          {required && " *"}
        </span>
      </label>
      {children({ id, "aria-invalid": error ? true : undefined, "aria-describedby": described })}
      {hint && (
        <p className="field__hint" id={hintId}>
          {hint}
        </p>
      )}
      {error && (
        <p className="field__error" id={errId}>
          {error}
        </p>
      )}
    </div>
  );
}

/* Inscription d'une structure partenaire : POST /forms/membership avec type = partenaire */
function PartnerForm() {
  const { t } = useTranslation();
  const lang = useLang();
  const formRef = useRef(null);
  const [status, setStatus] = useState("idle");
  const [error, setError] = useState(null);

  async function onSubmit(e) {
    e.preventDefault();
    const form = new FormData(e.currentTarget);
    if (form.get("website")) return; // piège à robots
    const value = (k) => String(form.get(k) ?? "").trim();
    const body = {
      type: "partenaire",
      organization: value("organization"),
      organization_type: value("organization_type") || null,
      organization_website: value("organization_website") || null,
      name: value("name"),
      email: value("email"),
      phone: value("phone") || null,
      region: value("region") || null,
      motivation: value("motivation"),
      consent: form.get("consent") === "1",
      website: "",
    };
    setStatus("sending");
    setError(null);
    try {
      await apiPost("/forms/membership", body, lang);
      formRef.current?.reset();
      setStatus("done");
    } catch (err) {
      const described = describeFormError(err, t);
      setError(described);
      setStatus("error");
      const first = Object.keys(described.fields)[0];
      if (first) formRef.current?.elements.namedItem(first)?.focus?.();
    }
  }

  const fe = error?.fields || {};

  if (status === "done") {
    return (
      <div className="idea__success engage-success" role="status">
        <Icon name="check" size={40} />
        <p>{t("membership.partnerSuccess")}</p>
        <button type="button" className="btn btn--outline btn--sm" onClick={() => setStatus("idle")}>
          {t("membership.again")}
        </button>
      </div>
    );
  }

  return (
    <form className="form membership-form" onSubmit={onSubmit} ref={formRef} noValidate>
      <div className="form__row">
        <Field id="p-organization" label={t("membership.organization")} required error={fe.organization}>
          {(a) => <input {...a} name="organization" required autoComplete="organization" maxLength={191} />}
        </Field>
        <Field id="p-organization-type" label={t("membership.organizationType")} error={fe.organization_type}>
          {(a) => (
            <select {...a} name="organization_type" defaultValue="">
              <option value="">{t("membership.chooseType")}</option>
              {ORGANIZATION_TYPES.map((k) => (
                <option key={k} value={k}>
                  {t(`membership.organizationTypes.${k}`)}
                </option>
              ))}
            </select>
          )}
        </Field>
      </div>
      <Field id="p-organization-website" label={t("membership.organizationWebsite")} error={fe.organization_website}>
        {(a) => <input {...a} name="organization_website" type="url" inputMode="url" placeholder="https://" autoComplete="url" maxLength={255} />}
      </Field>
      <div className="form__row">
        <Field id="p-name" label={t("membership.contactName")} required error={fe.name}>
          {(a) => <input {...a} name="name" required autoComplete="name" maxLength={150} />}
        </Field>
        <Field id="p-email" label={t("form.email")} required error={fe.email}>
          {(a) => <input {...a} name="email" type="email" required autoComplete="email" maxLength={191} />}
        </Field>
      </div>
      <div className="form__row">
        <Field id="p-phone" label={t("form.phone")} error={fe.phone}>
          {(a) => <input {...a} name="phone" type="tel" autoComplete="tel" maxLength={40} />}
        </Field>
        <Field id="p-region" label={t("newsPage.region")} error={fe.region}>
          {(a) => (
            <select {...a} name="region" defaultValue="">
              <option value="">{t("membership.noRegion")}</option>
              {REGION_SLUGS.map((s) => (
                <option key={s} value={s}>
                  {REGION_NAMES[s]}
                </option>
              ))}
            </select>
          )}
        </Field>
      </div>
      <Field id="p-motivation" label={t("membership.partnerMessage")} hint={t("membership.partnerMessageHint")} required error={fe.motivation}>
        {(a) => <textarea {...a} name="motivation" rows={6} required maxLength={5000} />}
      </Field>

      <div className={`field field--check ${fe.consent ? "field--error" : ""}`}>
        <label className="check">
          <input type="checkbox" name="consent" value="1" required aria-invalid={fe.consent ? true : undefined} aria-describedby={fe.consent ? "p-consent-error" : undefined} />
          <span>{t("membership.consent")} *</span>
        </label>
        {fe.consent && (
          <p className="field__error" id="p-consent-error">
            {fe.consent}
          </p>
        )}
      </div>

      <label className="sr-only" aria-hidden="true">
        Site web
        <input name="website" tabIndex={-1} autoComplete="off" />
      </label>
      {error && (
        <p className="form__error" role="alert">
          {error.message}
        </p>
      )}
      <button className="btn btn--red" type="submit" disabled={status === "sending"}>
        {status === "sending" ? t("sending") : t("send")}
        <Icon name="arrow" size={18} />
      </button>
    </form>
  );
}

/* Page « S'engager » : inscription des partenaires uniquement */
export default function EngagePage() {
  const { t } = useTranslation();
  const formRef = useRef(null);
  const { hash } = useLocation();
  const points = t("engagePage.partnerPoints", { returnObjects: true });

  // Arrivée depuis un lien « …#formulaire » (page Partenaires) : directement au formulaire
  useEffect(() => {
    if (hash === "#formulaire") requestAnimationFrame(() => formRef.current?.scrollIntoView({ block: "start" }));
  }, [hash]);

  return (
    <SitePage slug="s-engager">
      <section className="section idea" id="formulaire" ref={formRef} aria-labelledby="engage-form-title">
        <div className="container detail__narrow">
          {Array.isArray(points) && (
            <ul className="engage-points">
              {points.map((pt) => (
                <li key={pt}>
                  <Icon name="check" size={18} /> {pt}
                </li>
              ))}
            </ul>
          )}
          <h2 id="engage-form-title">{t("membership.formTitle")}</h2>
          <p className="form-intro">{t("membership.required")}</p>
          <PartnerForm />
        </div>
      </section>
    </SitePage>
  );
}
