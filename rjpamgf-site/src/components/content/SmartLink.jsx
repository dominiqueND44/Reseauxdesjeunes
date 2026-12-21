import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useHref } from "../../hooks/useLang.js";

/* Lien saisi dans le back-office : adresse du site (sans langue) ou lien complet (https://, mailto:, tel:) */
function isExternal(path) {
  return /^(https?:|mailto:|tel:|\/\/)/i.test(String(path || "").trim());
}

export default function SmartLink({ path, className, children, ...rest }) {
  const { t } = useTranslation();
  const href = useHref();
  const target = String(path ?? "").trim();
  if (isExternal(target)) {
    const web = /^(https?:|\/\/)/i.test(target);
    return (
      <a href={target} className={className} {...(web ? { target: "_blank", rel: "noopener noreferrer" } : {})} {...rest}>
        {children}
        {web && <span className="sr-only"> ({t("newWindow")})</span>}
      </a>
    );
  }
  return (
    <Link to={href(target)} className={className} {...rest}>
      {children}
    </Link>
  );
}
