import { useEffect, useRef, useState } from "react";
import { useLang } from "../hooks/useLang.js";

function Counter({ value }) {
  const ref = useRef(null);
  const lang = useLang();
  const [n, setN] = useState(0);
  useEffect(() => {
    const el = ref.current;
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduce || !("IntersectionObserver" in window)) {
      setN(value);
      return;
    }
    const io = new IntersectionObserver(([e]) => {
      if (!e.isIntersecting) return;
      io.disconnect();
      const start = performance.now();
      const step = (now) => {
        const p = Math.min((now - start) / 1600, 1);
        setN(Math.round(value * (1 - Math.pow(1 - p, 3))));
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    });
    io.observe(el);
    return () => io.disconnect();
  }, [value]);
  return (
    <span ref={ref} aria-label={String(value)}>
      {n.toLocaleString(lang === "en" ? "en-GB" : "fr-FR")}
    </span>
  );
}

export default function KeyFigures({ data }) {
  return (
    <section className="figures" aria-labelledby="figures-title">
      <div className="figures__bg" aria-hidden="true" />
      <div className="container figures__inner">
        <h2 id="figures-title" className="figures__title">
          {data.title}
        </h2>
        <ul className="figures__list">
          {data.items.map((item, i) => (
            <li key={i} className="figures__item">
              <strong className="figures__value">
                <Counter value={item.value} />
                {item.suffix && <span className="figures__suffix">{item.suffix}</span>}
              </strong>
              <span className="figures__label">{item.label}</span>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
