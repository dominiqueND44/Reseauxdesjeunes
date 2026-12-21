import { useTranslation } from "react-i18next";
import { useTheme } from "../../hooks/useTheme.js";
import Icon from "../ui/Icon.jsx";

/* Bouton mode clair / mode sombre (l'icône montre le mode vers lequel on bascule) */
export default function ThemeToggle({ className = "icon-btn" }) {
  const { theme, toggle } = useTheme();
  const { t } = useTranslation();
  const dark = theme === "dark";
  const label = dark ? t("theme.toLight") : t("theme.toDark");
  return (
    <button type="button" className={`theme-toggle ${className}`} onClick={toggle} aria-label={label} aria-pressed={dark} title={label}>
      <Icon name={dark ? "sun" : "moon"} size={20} />
    </button>
  );
}
