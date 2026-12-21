import { useState } from "react";
import { useTranslation } from "react-i18next";
import { apiPost } from "../api/client.js";
import { useLang } from "../hooks/useLang.js";
import Icon from "../components/ui/Icon.jsx";
import { describeFormError } from "../utils/formErrors.js";

export default function Newsletter({ data }) {
  const { t } = useTranslation();
  const lang = useLang();
  const [status, setStatus] = useState("idle");
  const [error, setError] = useState(null);

  async function onSubmit(e) {
    e.preventDefault();
    const form = new FormData(e.currentTarget);
    setStatus("sending");
    setError(null);
    try {
      await apiPost("/newsletter", { email: form.get("email") }, lang);
      setStatus("done");
    } catch (err) {
      const d = describeFormError(err, t);
      setError(d.fields.email || d.message);
      setStatus("error");
    }
  }

  return (
    <section className="newsletter">
      <div className="container newsletter__inner">
        <div className="newsletter__text">
          <span className="newsletter__icon" aria-hidden="true">
            <Icon name="mail" size={26} />
          </span>
          <div>
            <h2>{data.title}</h2>
            <p>{data.text}</p>
          </div>
        </div>
        {status === "done" ? (
          <p className="newsletter__done" role="status">
            <Icon name="check" size={22} /> {data.success}
          </p>
        ) : (
          <form className="newsletter__form" onSubmit={onSubmit}>
            <label className="sr-only" htmlFor="nl-email">
              {t("emailPlaceholder")}
            </label>
            <input
              id="nl-email"
              name="email"
              type="email"
              required
              maxLength={191}
              placeholder={t("emailPlaceholder")}
              autoComplete="email"
              aria-invalid={error ? true : undefined}
              aria-describedby={error ? "nl-email-error" : undefined}
            />
            <button className="btn btn--dark" type="submit" disabled={status === "sending"}>
              {status === "sending" ? t("sending") : t("subscribe")}
              <Icon name="arrow" size={18} />
            </button>
            {error && (
              <p className="form__error" id="nl-email-error" role="alert">
                {error}
              </p>
            )}
          </form>
        )}
      </div>
    </section>
  );
}
