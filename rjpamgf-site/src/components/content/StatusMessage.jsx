import { useTranslation } from "react-i18next";
import Icon from "../ui/Icon.jsx";

export function EmptyState({ text, children }) {
  const { t } = useTranslation();
  return (
    <div className="state state--empty" role="status">
      <span className="state__icon" aria-hidden="true">
        <Icon name="search" size={26} />
      </span>
      <p>{text || t("status.empty")}</p>
      {children}
    </div>
  );
}

export function ErrorState({ error, onRetry }) {
  const { t } = useTranslation();
  return (
    <div className="state state--error" role="alert">
      <span className="state__icon" aria-hidden="true">
        <Icon name="close" size={26} />
      </span>
      <p className="state__title">{t("status.errorTitle")}</p>
      <p>{error?.timeout ? t("status.timeout") : t("status.errorText")}</p>
      {onRetry && (
        <button type="button" className="btn btn--green btn--sm" onClick={onRetry}>
          {t("status.retry")}
        </button>
      )}
    </div>
  );
}
