import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import Icon from "../ui/Icon.jsx";

async function copyText(text) {
  if (navigator.clipboard?.writeText) {
    await navigator.clipboard.writeText(text);
    return;
  }
  const area = document.createElement("textarea");
  area.value = text;
  area.setAttribute("readonly", "");
  area.style.position = "fixed";
  area.style.opacity = "0";
  document.body.appendChild(area);
  area.select();
  document.execCommand("copy");
  area.remove();
}

export default function ShareButtons({ title }) {
  const { t } = useTranslation();
  const [copied, setCopied] = useState(false);
  const url = window.location.href.split("#")[0];
  const u = encodeURIComponent(url);

  useEffect(() => {
    if (!copied) return undefined;
    const id = setTimeout(() => setCopied(false), 2500);
    return () => clearTimeout(id);
  }, [copied]);

  const links = [
    { network: "facebook", label: "Facebook", href: `https://www.facebook.com/sharer/sharer.php?u=${u}` },
    { network: "x", label: "X", href: `https://x.com/intent/post?url=${u}&text=${encodeURIComponent(title || "")}` },
    { network: "linkedin", label: "LinkedIn", href: `https://www.linkedin.com/sharing/share-offsite/?url=${u}` },
    { network: "whatsapp", label: "WhatsApp", href: `https://wa.me/?text=${encodeURIComponent(title ? `${title} ${url}` : url)}` },
  ];

  return (
    <div className="share">
      <p className="share__title">{t("article.share")}</p>
      <ul className="share__list">
        {links.map((l) => (
          <li key={l.network}>
            <a
              href={l.href}
              target="_blank"
              rel="noopener noreferrer"
              className={`share__btn share__btn--${l.network}`}
              aria-label={t("article.shareOn", { network: l.label })}
              title={t("article.shareOn", { network: l.label })}
            >
              <Icon name={l.network} size={18} />
            </a>
          </li>
        ))}
        <li>
          <button
            type="button"
            className="share__btn share__btn--copy"
            onClick={() => copyText(url).then(() => setCopied(true), () => setCopied(false))}
            aria-label={t("article.copy")}
            title={t("article.copy")}
          >
            <Icon name={copied ? "check" : "link"} size={18} />
          </button>
        </li>
      </ul>
      <p className="share__status" role="status" aria-live="polite">
        {copied ? t("article.copied") : ""}
      </p>
    </div>
  );
}
