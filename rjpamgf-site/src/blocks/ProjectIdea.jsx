import { useRef, useState } from "react";
import { useTranslation } from "react-i18next";
import { apiPost } from "../api/client.js";
import { useLang } from "../hooks/useLang.js";
import { useSettings } from "../components/layout/SettingsContext.jsx";
import Icon from "../components/ui/Icon.jsx";
import { describeFormError } from "../utils/formErrors.js";

function Field({ name, label, required, error, multiline, ...props }) {
  const errId = `idea-${name}-error`;
  const common = {
    id: `idea-${name}`,
    name,
    required,
    "aria-invalid": error ? true : undefined,
    "aria-describedby": error ? errId : undefined,
    ...props,
  };
  return (
    <div className={`field ${error ? "field--error" : ""}`}>
      <label htmlFor={common.id}>
        <span>
          {label}
          {required && " *"}
        </span>
      </label>
      {multiline ? <textarea rows={5} {...common} /> : <input {...common} />}
      {error && (
        <p className="field__error" id={errId}>
          {error}
        </p>
      )}
    </div>
  );
}

export default function ProjectIdea({ data, showContact = true }) {
  const { t } = useTranslation();
  const lang = useLang();
  const settings = useSettings();
  const formRef = useRef(null);
  const [status, setStatus] = useState("idle");
  const [error, setError] = useState(null);

  async function onSubmit(e) {
    e.preventDefault();
    const form = new FormData(e.currentTarget);
    if (form.get("website")) return; // piège à robots
    setStatus("sending");
    setError(null);
    try {
      await apiPost("/forms/project-idea", Object.fromEntries(form), lang);
      formRef.current?.reset();
      setStatus("done");
    } catch (err) {
      const described = describeFormError(err, t);
      setError(described);
      setStatus("error");
      // Place le curseur sur le premier champ en erreur
      const first = Object.keys(described.fields)[0];
      if (first) formRef.current?.elements.namedItem(first)?.focus?.();
    }
  }

  const c = settings?.contact;
  const fe = error?.fields || {};

  return (
    <section className="section idea" id="idee-de-projet">
      <div className="container idea__grid">
        <div className="idea__intro">
          {data.eyebrow && <p className="eyebrow">{data.eyebrow}</p>}
          <h2>{data.title}</h2>
          {data.text && <p>{data.text}</p>}
          {showContact && c && (
            <ul className="idea__contact">
              {c.phone && (
                <li>
                  <Icon name="phone" size={20} />
                  <a href={`tel:${c.phone.replace(/\s/g, "")}`}>{c.phone}</a>
                </li>
              )}
              {c.email && (
                <li>
                  <Icon name="mail" size={20} />
                  <a href={`mailto:${c.email}`}>{c.email}</a>
                </li>
              )}
              {c.whatsapp && (
                <li>
                  <Icon name="whatsapp" size={20} />
                  <a href={`https://wa.me/${c.whatsapp}`} target="_blank" rel="noopener noreferrer">
                    WhatsApp
                  </a>
                </li>
              )}
            </ul>
          )}
        </div>

        {status === "done" ? (
          <div className="idea__success" role="status">
            <Icon name="check" size={40} />
            <p>{data.success}</p>
          </div>
        ) : (
          <form className="form" onSubmit={onSubmit} ref={formRef}>
            <div className="form__row">
              <Field name="name" label={t("form.name")} required autoComplete="name" maxLength={150} error={fe.name} />
              <Field name="phone" label={t("form.phone")} type="tel" autoComplete="tel" maxLength={40} error={fe.phone} />
            </div>
            <Field name="email" label={t("form.email")} type="email" required autoComplete="email" maxLength={191} error={fe.email} />
            <Field name="message" label={t("form.message")} required multiline maxLength={5000} error={fe.message} />
            <label className="sr-only" aria-hidden="true">
              Site web
              <input name="website" tabIndex={-1} autoComplete="off" />
            </label>
            {error && (
              <p className="form__error" role="alert">
                {error.message}
              </p>
            )}
            <button className="btn btn--green" type="submit" disabled={status === "sending"}>
              {status === "sending" ? t("sending") : t("send")}
              <Icon name="arrow" size={18} />
            </button>
          </form>
        )}
      </div>
    </section>
  );
}
