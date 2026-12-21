/*
 * Mesure d'audience du site, sans cookie et sans donnée personnelle (statistiques de l'administration).
 * - Rien n'est envoyé sans API (mode démonstration) ni si le navigateur demande de ne pas être suivi
 *   (Do Not Track, Global Privacy Control).
 * - Envois par navigator.sendBeacon (JSON en text/plain) : la navigation n'est jamais ralentie.
 * - Performance mesurée sur les vrais visiteurs : TTFB, FCP, LCP, CLS à l'arrivée sur le site, INP et temps passé par page.
 */
const API_URL = import.meta.env.VITE_API_URL?.replace(/\/$/, "");

const optedOut =
  typeof navigator !== "undefined" &&
  (navigator.doNotTrack === "1" || window.doNotTrack === "1" || navigator.globalPrivacyControl === true);

export const analyticsEnabled = Boolean(API_URL) && !optedOut && typeof window !== "undefined";

function send(route, body) {
  if (!analyticsEnabled) return;
  const url = `${API_URL}/stats/${route}`;
  const payload = JSON.stringify(body);
  try {
    if (navigator.sendBeacon?.(url, new Blob([payload], { type: "text/plain;charset=UTF-8" }))) return;
  } catch {
    /* repli ci-dessous */
  }
  fetch(url, { method: "POST", body: payload, keepalive: true, headers: { "Content-Type": "text/plain;charset=UTF-8" } }).catch(() => {});
}

function uuid() {
  if (crypto?.randomUUID) return crypto.randomUUID();
  return "10000000-1000-4000-8000-100000000000".replace(/[018]/g, (c) => (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16));
}

/* ---------- Performance (API du navigateur, sans bibliothèque) ---------- */

const landing = { ttfb: null, fcp: null, lcp: null, cls: 0 };
let maxInteraction = 0;

function observe(type, callback, options = {}) {
  try {
    const po = new PerformanceObserver((list) => list.getEntries().forEach(callback));
    po.observe({ type, buffered: true, ...options });
  } catch {
    /* navigateur sans cette mesure */
  }
}

if (analyticsEnabled) {
  const nav = performance.getEntriesByType?.("navigation")?.[0];
  if (nav) landing.ttfb = nav.responseStart;
  observe("paint", (e) => {
    if (e.name === "first-contentful-paint") landing.fcp = e.startTime;
  });
  observe("largest-contentful-paint", (e) => {
    landing.lcp = e.startTime;
  });
  observe("layout-shift", (e) => {
    if (!e.hadRecentInput) landing.cls += e.value;
  });
  // Réactivité : interaction la plus lente de la page en cours (approximation de l'INP)
  observe("event", (e) => {
    if (e.interactionId) maxInteraction = Math.max(maxInteraction, e.duration);
  }, { durationThreshold: 40 });
}

/* ---------- Pages vues ---------- */

let current = null; // { id, isLanding, visibleSince, visibleMs }

function visibleMs() {
  if (!current) return 0;
  return current.visibleMs + (current.visibleSince ? performance.now() - current.visibleSince : 0);
}

function leave() {
  if (!current) return;
  const body = { id: current.id, duration: Math.round(visibleMs()) };
  if (maxInteraction) body.inp = Math.round(maxInteraction);
  if (current.isLanding) {
    if (landing.ttfb != null) body.ttfb = Math.round(landing.ttfb);
    if (landing.fcp != null) body.fcp = Math.round(landing.fcp);
    if (landing.lcp != null) body.lcp = Math.round(landing.lcp);
    body.cls = Math.round(landing.cls * 10000) / 10000;
  }
  send("leave", body);
}

if (analyticsEnabled) {
  // Onglet caché ou fermé : on envoie ce qu'on sait (renvoyé, complété, si la personne revient)
  document.addEventListener("visibilitychange", () => {
    if (!current) return;
    if (document.visibilityState === "hidden") {
      current.visibleMs = visibleMs();
      current.visibleSince = null;
      leave();
    } else {
      current.visibleSince = performance.now();
    }
  });
  // Départ du site (fermeture, lien externe) : dernier envoi, le plus fiable sur mobile
  window.addEventListener("pagehide", () => {
    if (!current) return;
    current.visibleMs = visibleMs();
    current.visibleSince = null;
    leave();
  });
}

/* Nouvelle page affichée (changement d'adresse dans le site) ; path sans la langue */
export function trackPageView(path, lang) {
  if (!analyticsEnabled) return;
  // Même adresse signalée deux fois de suite (effets rejoués par React en développement) : une seule page vue
  if (current && current.path === path && current.lang === lang) return;
  const first = current === null;
  if (!first) leave();
  maxInteraction = 0;
  current = { id: uuid(), path, lang, isLanding: first, visibleSince: document.visibilityState === "visible" ? performance.now() : null, visibleMs: 0 };
  send("view", {
    id: current.id,
    path,
    lang,
    width: window.innerWidth,
    referrer: first ? document.referrer || null : null,
    landing: first,
  });
}

/* Action : search (label = recherche, value = nombre de résultats), download, outbound, quick_exit, not_found.
   La même action répétée dans la seconde (double clic, effet rejoué) n'est comptée qu'une fois. */
let lastEvent = { key: "", at: 0 };
export function trackEvent(type, { label = null, value = null, path = null, lang = "fr" } = {}) {
  const key = `${type}|${label}|${value}`;
  const now = Date.now();
  if (key === lastEvent.key && now - lastEvent.at < 1000) return;
  lastEvent = { key, at: now };
  send("event", { type, label, value, path: path ?? window.location.pathname, lang });
}

/* Téléchargements (PDF) et liens sortants, repérés sur tous les clics du site */
if (analyticsEnabled) {
  document.addEventListener(
    "click",
    (e) => {
      const a = e.target.closest?.("a[href]");
      if (!a) return;
      let url;
      try {
        url = new URL(a.href, window.location.href);
      } catch {
        return;
      }
      if (!/^https?:$/.test(url.protocol)) return;
      const lang = document.documentElement.lang === "en" ? "en" : "fr";
      if (/\.pdf$/i.test(url.pathname)) {
        trackEvent("download", { label: decodeURIComponent(url.pathname.split("/").pop() || url.href), lang });
      } else if (url.host !== window.location.host && url.href.indexOf(API_URL) !== 0) {
        trackEvent("outbound", { label: url.host.replace(/^www\./, "") + url.pathname.replace(/\/$/, ""), lang });
      }
    },
    { capture: true }
  );
}
