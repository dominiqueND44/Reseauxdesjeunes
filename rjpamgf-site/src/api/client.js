/*
 * Couche d'accès aux données.
 * - Si VITE_API_URL est défini (.env.development / .env.production), le site lit l'API Laravel.
 *   En production, il n'utilise JAMAIS les données de démonstration.
 *   En développement, il retombe sur src/mocks/data.js uniquement si l'API ne répond pas
 *   (serveur arrêté, délai dépassé), avec un avertissement dans la console.
 * - Sans VITE_API_URL, le site fonctionne entièrement sur les données de démonstration.
 *
 * Contrat de l'API Laravel (réponses déjà traduites, ?lang=fr|en, repli sur le français) :
 *   GET  /settings                 paramètres, coordonnées, réseaux, menu
 *   GET  /pages/{slug}             { slug, path, hero, seo, blocks: [{ id, type, data }] }
 *   GET  /pages?path=adresse       même réponse, page trouvée par son adresse (pages créées dans l'administration)
 *   GET  /news[?limit&category&region]   cartes actualité
 *   GET  /news/{slug}              carte + { body, project, regionSlug }
 *   GET  /domains, /domains/{slug} domaines d'intervention
 *   GET  /projects[?featured&status&limit], /projects/{slug}
 *   GET  /regions, /regions/{slug} 14 régions (point focal, projets, actualités)
 *   GET  /partners                 partenaires
 *   GET  /policies, /policies/{slug}   politiques du Réseau (document PDF facultatif)
 *   GET  /focal-points             points focaux régionaux (photo, présentation)
 *   GET  /team                     organigramme : niveaux et membres du bureau
 *   GET  /social-posts?limit=      publications des réseaux sociaux
 *   GET  /associations[?region]    associations membres
 *   GET  /events?when=upcoming|past, /events/{slug}   agenda
 *   GET  /documents[?type&limit]   documents à télécharger
 *   GET  /albums, /albums/{slug}   albums photos
 *   GET  /videos, /press-articles  vidéos, revue de presse
 *   GET  /search?q=                recherche dans tout le site
 *   POST /forms/membership         formulaire « S'engager » (partenaire, membre, bénévole)
 *   POST /forms/project-idea       formulaire « Une idée de projet ? »
 *   POST /newsletter               inscription à la lettre d'information
 */

const API_URL = import.meta.env.VITE_API_URL?.replace(/\/$/, "");
const IS_DEV = import.meta.env.DEV;
const TIMEOUT_MS = 10_000;
const CACHE_TTL_MS = 5 * 60_000;

/* Erreur d'API : status 0 = pas de réponse (réseau, délai dépassé) */
export class ApiError extends Error {
  constructor(status, message, { errors = null, timeout = false } = {}) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.errors = errors;
    this.timeout = timeout;
  }
}

export const isAbort = (err) => err?.name === "AbortError";

/* Transforme les champs { fr, en } en texte dans la langue voulue, avec repli sur le français */
export function localize(value, lang) {
  if (Array.isArray(value)) return value.map((v) => localize(v, lang));
  if (value && typeof value === "object") {
    const keys = Object.keys(value);
    if (keys.length && keys.every((k) => k === "fr" || k === "en")) {
      return value[lang] || value.fr || "";
    }
    return Object.fromEntries(keys.map((k) => [k, localize(value[k], lang)]));
  }
  return value;
}

/* Données de démonstration : chargées seulement quand on en a besoin (sans API, ou API arrêtée en développement) */
async function fromMock(path, lang) {
  const { mockFor } = await import("./mockApi.js");
  return localize(structuredClone(mockFor(path, lang)), lang);
}

/* ---------- Requêtes ---------- */

/* fetch avec délai maximal ; « signal » permet d'annuler de l'extérieur */
async function request(url, { signal, ...init } = {}) {
  const ctrl = new AbortController();
  let timedOut = false;
  const timer = setTimeout(() => {
    timedOut = true;
    ctrl.abort();
  }, TIMEOUT_MS);
  const onAbort = () => ctrl.abort();
  signal?.addEventListener("abort", onAbort);

  try {
    return await fetch(url, { ...init, signal: ctrl.signal, headers: { Accept: "application/json", ...init.headers } });
  } catch (err) {
    if (timedOut) throw new ApiError(0, "Délai dépassé", { timeout: true });
    if (signal?.aborted) throw err;
    throw new ApiError(0, err?.message || "Réseau indisponible");
  } finally {
    clearTimeout(timer);
    signal?.removeEventListener("abort", onAbort);
  }
}

async function fetchJson(path, lang, signal) {
  const sep = path.includes("?") ? "&" : "?";
  const res = await request(`${API_URL}${path}${sep}lang=${lang}`, { signal });
  if (!res.ok) throw new ApiError(res.status, `HTTP ${res.status}`);
  return res.json();
}

/* Cache en mémoire par URL + langue, et mise en commun des requêtes identiques en cours */
const cache = new Map(); // clé -> { data, at }
const inflight = new Map(); // clé -> { promise, ctrl, users }
const keyOf = (path, lang) => `${lang}|${path}`;

export function peek(path, lang) {
  const hit = cache.get(keyOf(path, lang));
  if (!hit) return undefined;
  if (Date.now() - hit.at > CACHE_TTL_MS) {
    cache.delete(keyOf(path, lang));
    return undefined;
  }
  return hit.data;
}

/* Oublie la réponse en cache : le prochain apiGet interroge l'API (contenus « en direct ») */
export function invalidate(path, lang) {
  cache.delete(keyOf(path, lang));
}

async function load(path, lang, signal) {
  if (!API_URL) return fromMock(path, lang);
  try {
    const data = await fetchJson(path, lang, signal);
    cache.set(keyOf(path, lang), { data, at: Date.now() });
    return data;
  } catch (err) {
    // Repli sur la démonstration : en développement seulement, et seulement si l'API ne répond pas
    if (IS_DEV && err instanceof ApiError && err.status === 0) {
      console.warn(`[api] ${path} : l'API ne répond pas (${err.message}), données de démonstration utilisées.`);
      return fromMock(path, lang);
    }
    throw err;
  }
}

/* Lecture d'une ressource. Si « signal » est annulé, la promesse est rejetée (AbortError) ;
   la requête réseau n'est interrompue que si plus personne ne l'attend. */
export function apiGet(path, lang = "fr", { signal } = {}) {
  const cached = peek(path, lang);
  if (cached !== undefined) return Promise.resolve(cached);

  const key = keyOf(path, lang);
  let entry = inflight.get(key);
  if (!entry) {
    const ctrl = new AbortController();
    entry = { ctrl, users: 0, promise: null };
    entry.promise = load(path, lang, ctrl.signal).finally(() => {
      if (inflight.get(key) === entry) inflight.delete(key);
    });
    inflight.set(key, entry);
  }
  entry.users += 1;
  const current = entry;

  return new Promise((resolve, reject) => {
    let done = false;
    const finish = (fn, value) => {
      if (done) return;
      done = true;
      current.users -= 1;
      signal?.removeEventListener("abort", onAbort);
      fn(value);
    };
    function onAbort() {
      finish(reject, new DOMException("Requête annulée", "AbortError"));
      // Laisse une chance à un nouvel abonné (re-rendu immédiat, StrictMode) avant d'interrompre
      queueMicrotask(() => {
        if (current.users === 0 && inflight.get(key) === current) {
          inflight.delete(key);
          current.ctrl.abort();
        }
      });
    }
    if (signal?.aborted) return onAbort();
    signal?.addEventListener("abort", onAbort, { once: true });
    current.promise.then(
      (data) => finish(resolve, data),
      (err) => finish(reject, err)
    );
  });
}

/* Envoi d'un formulaire en JSON.
   Erreurs : 422 -> err.errors = { champ: [messages] }, 429 -> trop d'envois, 0 -> pas de réponse. */
export async function apiPost(path, body, lang = "fr") {
  if (!API_URL) {
    await new Promise((r) => setTimeout(r, 600));
    return { ok: true };
  }
  const res = await request(`${API_URL}${path}?lang=${lang}`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body),
  });
  let json = null;
  try {
    json = await res.json();
  } catch {
    json = null;
  }
  if (!res.ok) throw new ApiError(res.status, json?.message || `HTTP ${res.status}`, { errors: json?.errors ?? null });
  return json ?? { ok: true };
}
