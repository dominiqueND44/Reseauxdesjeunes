import { useEffect, useRef, useState } from "react";
import { Link, NavLink, useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import logo from "../../assets/logo.png";
import Icon from "../ui/Icon.jsx";
import LanguageSwitch from "./LanguageSwitch.jsx";
import ThemeToggle from "./ThemeToggle.jsx";
import { useSettings } from "./SettingsContext.jsx";
import { useHref } from "../../hooks/useLang.js";

function DesktopItem({ item, href }) {
  const [open, setOpen] = useState(false);
  const ref = useRef(null);

  useEffect(() => {
    if (!open) return;
    const onDoc = (e) => !ref.current?.contains(e.target) && setOpen(false);
    const onKey = (e) => e.key === "Escape" && setOpen(false);
    document.addEventListener("mousedown", onDoc);
    document.addEventListener("keydown", onKey);
    return () => {
      document.removeEventListener("mousedown", onDoc);
      document.removeEventListener("keydown", onKey);
    };
  }, [open]);

  if (!item.children) {
    return (
      <li>
        <NavLink to={href(item.path)} end className="nav__link">
          {item.label}
        </NavLink>
      </li>
    );
  }

  return (
    <li
      ref={ref}
      className={`nav__item ${open ? "is-open" : ""}`}
      onMouseEnter={() => setOpen(true)}
      onMouseLeave={() => setOpen(false)}
    >
      <button type="button" className="nav__link nav__toggle" aria-expanded={open} onClick={() => setOpen((o) => !o)}>
        {item.label}
        <Icon name="chevron" size={14} />
      </button>
      <div className="nav__panel">
        <p className="nav__panel-title">{item.label}</p>
        <ul>
          {item.children.map((c) => (
            <li key={c.path}>
              <NavLink to={href(c.path)} end onClick={() => setOpen(false)}>
                {c.label}
                <Icon name="arrow" size={16} />
              </NavLink>
            </li>
          ))}
        </ul>
      </div>
    </li>
  );
}

function MobileMenu({ menu, href, onClose, t }) {
  const [openIdx, setOpenIdx] = useState(null);
  return (
    <div className="mobile-menu" role="dialog" aria-modal="true" aria-label={t("menu")}>
      <ul className="mobile-menu__list">
        {menu.map((item, i) =>
          item.children ? (
            <li key={item.path}>
              <button type="button" className="mobile-menu__toggle" aria-expanded={openIdx === i} onClick={() => setOpenIdx(openIdx === i ? null : i)}>
                {item.label}
                <Icon name="chevron" size={20} />
              </button>
              {openIdx === i && (
                <ul className="mobile-menu__sub">
                  {item.children.map((c) => (
                    <li key={c.path}>
                      <Link to={href(c.path)} onClick={onClose}>
                        {c.label}
                      </Link>
                    </li>
                  ))}
                </ul>
              )}
            </li>
          ) : (
            <li key={item.path}>
              <Link to={href(item.path)} onClick={onClose} className="mobile-menu__link">
                {item.label}
              </Link>
            </li>
          )
        )}
      </ul>
      <div className="mobile-menu__foot">
        <LanguageSwitch />
        <Link to={href("s-engager")} className="btn btn--red" onClick={onClose}>
          {t("engage")}
        </Link>
      </div>
    </div>
  );
}

export default function Header() {
  const settings = useSettings();
  const href = useHref();
  const { t } = useTranslation();
  const { pathname } = useLocation();
  const [mobile, setMobile] = useState(false);
  const [scrolled, setScrolled] = useState(false);

  useEffect(() => {
    setMobile(false);
  }, [pathname]);
  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 10);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);
  useEffect(() => {
    document.body.style.overflow = mobile ? "hidden" : "";
  }, [mobile]);

  const menu = settings?.menu ?? [];
  const contact = settings?.contact;

  return (
    <header className={`site-header ${scrolled ? "is-scrolled" : ""} ${mobile ? "is-menu-open" : ""}`}>
      <div className="topbar">
        <div className="container topbar__inner">
          {contact && (
            <ul className="topbar__contact">
              <li>
                <Icon name="phone" size={14} />
                <a href={`tel:${contact.phone.replace(/\s/g, "")}`}>{contact.phone}</a>
              </li>
              <li>
                <Icon name="mail" size={14} />
                <a href={`mailto:${contact.email}`}>{contact.email}</a>
              </li>
            </ul>
          )}
          <div className="topbar__right">
            <Link to={href("besoin-d-aide")} className="topbar__help">
              <Icon name="shield" size={14} />
              {t("footer.help")}
            </Link>
            <ul className="topbar__socials">
              {settings?.socials?.map((s) => (
                <li key={s.network}>
                  <a href={s.url} target="_blank" rel="noopener noreferrer" aria-label={s.label}>
                    <Icon name={s.network} size={14} />
                  </a>
                </li>
              ))}
            </ul>
            <LanguageSwitch />
          </div>
        </div>
      </div>

      <div className="site-header__main">
        <div className="container site-header__bar">
          <Link to={href()} className="site-header__brand" aria-label={settings?.site?.fullName ?? "RJPAMGF/ME"}>
            <img src={logo} alt="" width="86" height="54" />
            <span className="site-header__name">
              <strong>RJPAMGF/ME</strong>
              <small>{t("brandTag")}</small>
            </span>
          </Link>

          <nav className="nav" aria-label="Menu principal">
            <ul className="nav__list">
              {menu.map((item) => (
                <DesktopItem key={item.path} item={item} href={href} />
              ))}
            </ul>
          </nav>

          <div className="site-header__tools">
            <ThemeToggle />
            <Link to={href("recherche")} className="icon-btn" aria-label={t("search")}>
              <Icon name="search" size={20} />
            </Link>
            <Link to={href("s-engager")} className="btn btn--red btn--sm site-header__cta">
              {t("engage")}
              <Icon name="heart" size={16} />
            </Link>
            <button type="button" className="icon-btn site-header__burger" aria-expanded={mobile} aria-label={mobile ? t("close") : t("menu")} onClick={() => setMobile((m) => !m)}>
              <Icon name={mobile ? "close" : "menu"} size={24} />
            </button>
          </div>
        </div>
      </div>
      {mobile && <MobileMenu menu={menu} href={href} onClose={() => setMobile(false)} t={t} />}
    </header>
  );
}
