/* Date « YYYY-MM-DD » lue en heure locale (évite le décalage d'un jour selon le fuseau) */
export function parseDate(iso) {
  if (!iso) return null;
  const [y, m, d] = String(iso).slice(0, 10).split("-").map(Number);
  return new Date(y, (m || 1) - 1, d || 1);
}

/* Taille de fichier lisible : « 850 Ko », « 1,2 Mo » (virgule en français) */
export function formatSize(bytes, lang) {
  const n = Number(bytes);
  if (!Number.isFinite(n) || n <= 0) return "";
  const units = lang === "en" ? ["B", "KB", "MB", "GB"] : ["o", "Ko", "Mo", "Go"];
  let i = 0;
  let value = n;
  while (value >= 1024 && i < units.length - 1) {
    value /= 1024;
    i += 1;
  }
  const digits = i >= 2 && value < 10 ? 1 : 0;
  return `${value.toLocaleString(lang === "en" ? "en-GB" : "fr-FR", { maximumFractionDigits: digits })} ${units[i]}`;
}

/* Période d'un événement : « 12 mai 2026 » ou « 12 - 13 mai 2026 » / « 30 mai - 2 juin 2026 » */
export function formatDateRange(start, end, lang) {
  if (!end || end === start) return formatDate(start, lang);
  const a = parseDate(start);
  const b = parseDate(end);
  if (!a || !b) return formatDate(start, lang);
  const sameYear = a.getFullYear() === b.getFullYear();
  const sameMonth = sameYear && a.getMonth() === b.getMonth();
  const left = formatDate(start, lang, sameMonth ? { day: "numeric" } : sameYear ? { day: "numeric", month: "long" } : undefined);
  return `${left} - ${formatDate(end, lang)}`;
}

export function formatDate(iso, lang, options = { day: "numeric", month: "long", year: "numeric" }) {
  const date = parseDate(iso);
  if (!date || Number.isNaN(date.getTime())) return "";
  return date.toLocaleDateString(lang === "en" ? "en-GB" : "fr-FR", options);
}

/* Date de publication relative : « il y a 5 minutes », « hier », puis date complète au-delà de 7 jours.
   iso : date-heure ISO 8601 (publishedAt) ; now : horodatage de référence (re-rendu périodique). */
export function formatRelative(iso, lang, now = Date.now()) {
  const date = new Date(iso);
  if (!iso || Number.isNaN(date.getTime())) return "";
  const seconds = Math.round((date.getTime() - now) / 1000);
  const abs = Math.abs(seconds);
  const rtf = new Intl.RelativeTimeFormat(lang === "en" ? "en-GB" : "fr-FR", { numeric: "auto" });
  if (abs < 60) return rtf.format(0, "second");
  if (abs < 3600) return rtf.format(Math.round(seconds / 60), "minute");
  if (abs < 86400) return rtf.format(Math.round(seconds / 3600), "hour");
  if (abs < 7 * 86400) return rtf.format(Math.round(seconds / 86400), "day");
  return date.toLocaleDateString(lang === "en" ? "en-GB" : "fr-FR", { day: "numeric", month: "long", year: "numeric" });
}
