import { useEffect, useRef, useState } from "react";
import { useTranslation } from "react-i18next";
import Icon from "../ui/Icon.jsx";

/* Bouton « Remonter » : apparaît après un peu de défilement.
   L'anneau autour du bouton indique la progression dans la page. */
export default function ScrollTop() {
  const { t } = useTranslation();
  const [visible, setVisible] = useState(false);
  const ref = useRef(null);

  useEffect(() => {
    const onScroll = () => {
      const max = document.documentElement.scrollHeight - window.innerHeight;
      const progress = max > 0 ? Math.min(window.scrollY / max, 1) : 0;
      ref.current?.style.setProperty("--progress", progress.toFixed(3));
      setVisible(window.scrollY > 600);
    };
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    window.addEventListener("resize", onScroll);
    return () => {
      window.removeEventListener("scroll", onScroll);
      window.removeEventListener("resize", onScroll);
    };
  }, []);

  function goTop() {
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    window.scrollTo({ top: 0, behavior: reduce ? "auto" : "smooth" });
    document.getElementById("contenu")?.focus({ preventScroll: true });
  }

  return (
    <button
      ref={ref}
      type="button"
      className={`to-top ${visible ? "is-visible" : ""}`}
      onClick={goTop}
      aria-label={t("backToTop")}
      title={t("backToTop")}
      tabIndex={visible ? 0 : -1}
      aria-hidden={!visible}
    >
      <Icon name="arrowUp" size={20} />
    </button>
  );
}
