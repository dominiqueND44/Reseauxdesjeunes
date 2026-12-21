import { useCallback, useEffect, useState } from "react";

/* Thème clair / sombre.
   - Choix enregistré dans le navigateur (localStorage) quand le visiteur clique sur le bouton.
   - Sans choix enregistré : suit le réglage de l'appareil, y compris s'il change.
   Le script en tête de index.html applique le thème avant l'affichage (pas de flash blanc). */
const KEY = "rjpamgf-theme";
const COLORS = { light: "#104424", dark: "#0b140e" };

function readStored() {
  try {
    const v = localStorage.getItem(KEY);
    return v === "dark" || v === "light" ? v : null;
  } catch {
    return null;
  }
}

function systemTheme() {
  return window.matchMedia?.("(prefers-color-scheme: dark)").matches ? "dark" : "light";
}

function applyTheme(theme) {
  document.documentElement.dataset.theme = theme;
  document.querySelector('meta[name="theme-color"]')?.setAttribute("content", COLORS[theme]);
}

export function useTheme() {
  const [theme, setTheme] = useState(() => document.documentElement.dataset.theme || readStored() || systemTheme());

  useEffect(() => {
    applyTheme(theme);
  }, [theme]);

  // Suit le réglage de l'appareil tant que le visiteur n'a rien choisi
  useEffect(() => {
    const mq = window.matchMedia?.("(prefers-color-scheme: dark)");
    if (!mq) return undefined;
    const onChange = (e) => !readStored() && setTheme(e.matches ? "dark" : "light");
    mq.addEventListener("change", onChange);
    return () => mq.removeEventListener("change", onChange);
  }, []);

  const toggle = useCallback(() => {
    setTheme((current) => {
      const next = current === "dark" ? "light" : "dark";
      try {
        localStorage.setItem(KEY, next);
      } catch {
        /* navigation privée : le choix vaut pour cette visite seulement */
      }
      return next;
    });
  }, []);

  return { theme, toggle };
}
