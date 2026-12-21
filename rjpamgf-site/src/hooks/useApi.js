import { useCallback, useEffect, useState } from "react";
import { useLang } from "./useLang.js";
import { apiGet, invalidate, isAbort, peek } from "../api/client.js";

/*
 * Charge une ressource de l'API dans la langue courante.
 * - Réponse immédiate si elle est déjà en cache (pas de rechargement de /settings à chaque page).
 * - La requête est annulée quand le composant disparaît (changement de page).
 * - Renvoie { data, error, loading, retry } ; error.status === 404 pour un contenu introuvable.
 * Passer path = null pour ne rien charger.
 * options.refreshMs : recharge régulièrement (contenus en direct, ex. réseaux sociaux),
 *   seulement quand l'onglet est visible ; les données affichées restent en place pendant le rechargement.
 */
export function useApi(path, { refreshMs = 0 } = {}) {
  const lang = useLang();
  const key = path ? `${lang}|${path}` : null;
  const [state, setState] = useState({ key: null, data: null, error: null });
  const [attempt, setAttempt] = useState(0);
  const cached = path ? peek(path, lang) : undefined;

  useEffect(() => {
    if (!path || peek(path, lang) !== undefined) return undefined;
    const ctrl = new AbortController();
    apiGet(path, lang, { signal: ctrl.signal }).then(
      (data) => setState({ key, data, error: null }),
      (error) => {
        if (isAbort(error)) return;
        if (import.meta.env.DEV) console.error(`[api] ${path}`, error);
        // Rafraîchissement en échec : on garde les données déjà affichées
        setState((s) => (s.key === key && s.data != null ? s : { key, data: null, error }));
      }
    );
    return () => ctrl.abort();
  }, [key, path, lang, attempt]);

  // Rechargement périodique (onglet visible) et au retour sur l'onglet
  useEffect(() => {
    if (!path || !refreshMs) return undefined;
    const refresh = () => {
      if (document.visibilityState !== "visible") return;
      invalidate(path, lang);
      setAttempt((n) => n + 1);
    };
    const id = setInterval(refresh, refreshMs);
    document.addEventListener("visibilitychange", refresh);
    return () => {
      clearInterval(id);
      document.removeEventListener("visibilitychange", refresh);
    };
  }, [path, lang, refreshMs]);

  const retry = useCallback(() => {
    setState((s) => ({ ...s, error: null }));
    setAttempt((n) => n + 1);
  }, []);

  // Pendant un changement d'adresse, ne jamais montrer les données de la ressource précédente
  const current = state.key === key ? state : { data: null, error: null };
  const data = cached ?? current.data;
  const error = data == null ? current.error : null;
  return { data, error, loading: Boolean(path) && data == null && !error, retry };
}
