import { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from "react";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import SitePage from "../../components/content/SitePage.jsx";
import RichText from "../../components/content/RichText.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import Avatar from "../../components/cards/Avatar.jsx";
import Icon from "../../components/ui/Icon.jsx";

const ZOOM_MIN = 0.3;
const ZOOM_MAX = 1.3;
const ZOOM_STEP = 0.1;
const DRAG_THRESHOLD = 6;

/* Fiche détaillée d'un membre, dans une fenêtre accessible (Échap ou bouton pour fermer) */
function MemberDialog({ member, onClose }) {
  const { t } = useTranslation();
  const ref = useRef(null);

  useEffect(() => {
    const dialog = ref.current;
    if (member && dialog && !dialog.open) dialog.showModal();
  }, [member]);

  if (!member) return null;
  return (
    <dialog ref={ref} className="member-dialog" aria-labelledby="member-name" onClose={onClose} onClick={(e) => e.target === ref.current && ref.current.close()}>
      <div className="member-dialog__inner">
        <button type="button" className="icon-btn member-dialog__close" onClick={() => ref.current?.close()} aria-label={t("close")}>
          <Icon name="close" size={22} />
        </button>
        <Avatar name={member.name} photo={member.photo} size="lg" />
        <p className="member-dialog__role">{member.role}</p>
        <h2 id="member-name">{member.name}</h2>
        {member.group && <p className="member-dialog__group">{member.group}</p>}
        {member.region && (
          <p className="member-dialog__region">
            <Icon name="pin" size={15} /> {member.region}
          </p>
        )}
        {member.bio ? <RichText text={member.bio} /> : <p className="member-dialog__empty">{t("team.noBio")}</p>}
        {(member.email || member.linkedin) && (
          <ul className="member-dialog__links">
            {member.email && (
              <li>
                <a href={`mailto:${member.email}`} className="btn btn--outline btn--sm">
                  <Icon name="mail" size={16} /> {member.email}
                </a>
              </li>
            )}
            {member.linkedin && (
              <li>
                <a href={member.linkedin} target="_blank" rel="noopener noreferrer" className="btn btn--outline btn--sm">
                  <Icon name="linkedin" size={16} /> LinkedIn
                  <span className="sr-only"> ({t("newWindow")})</span>
                </a>
              </li>
            )}
          </ul>
        )}
      </div>
    </dialog>
  );
}

/* Personne : une ligne (photo, nom, rôle) ; le responsable a une ligne plus grande et mise en avant */
function Person({ member, lead, onOpen }) {
  const { t } = useTranslation();
  return (
    <button type="button" className={`org-person ${lead ? "org-person--lead" : ""}`} onClick={() => onOpen(member)} aria-haspopup="dialog">
      <Avatar name={member.name} photo={member.photo} size={lead ? "sm" : "xs"} />
      <span className="org-person__body">
        <span className="org-person__name">{member.name}</span>
        <span className="org-person__role">{member.role}</span>
        {lead && <span className="org-person__badge">{t("team.lead")}</span>}
      </span>
    </button>
  );
}

/* Un niveau : même cadre pour tous (en-tête coloré selon le rang, responsable, puis liste des membres) */
function GroupCard({ node, collapsed, onToggle, onOpen }) {
  const { t } = useTranslation();
  const { group, children } = node;
  const ordered = [...group.members.filter((m) => m.lead), ...group.members.filter((m) => !m.lead)];
  const open = (m) => onOpen({ ...m, group: group.title });

  return (
    <article className="org-group" aria-labelledby={`org-${group.slug}`}>
      <header className="org-group__head" title={group.description || undefined}>
        <h2 id={`org-${group.slug}`} className="org-group__title">
          {group.title}
        </h2>
        {group.members.length > 0 && (
          <span className="org-group__count" aria-label={t("team.members", { count: group.members.length })}>
            {group.members.length}
          </span>
        )}
      </header>
      {group.description && <p className="org-group__desc">{group.description}</p>}
      {ordered.length > 0 && (
        <ul className="org-group__people">
          {ordered.map((m) => (
            <li key={m.id}>
              <Person member={m} lead={m.lead} onOpen={open} />
            </li>
          ))}
        </ul>
      )}

      {children.length > 0 && (
        <button type="button" className={`org-group__toggle ${collapsed ? "is-collapsed" : ""}`} aria-expanded={!collapsed} onClick={() => onToggle(group.slug)}>
          <span className="sr-only">{collapsed ? t("team.expand") : t("team.collapse")}</span>
          <Icon name="chevron" size={16} />
          {collapsed && <span className="org-group__hidden">{t("team.hidden", { count: countDescendants(node) })}</span>}
        </button>
      )}
    </article>
  );
}

function countDescendants(node) {
  return node.children.reduce((n, c) => n + 1 + countDescendants(c), 0);
}

/* Branche de l'arbre : le niveau, puis ses sous-niveaux côte à côte, reliés par des traits */
function Branch({ node, depth, collapsedSet, onToggle, onOpen }) {
  const collapsed = collapsedSet.has(node.group.slug);
  return (
    <li className="org-node" style={{ "--depth": depth }} data-depth={Math.min(depth, 3)}>
      <GroupCard node={node} collapsed={collapsed} onToggle={onToggle} onOpen={onOpen} />
      {node.children.length > 0 && !collapsed && (
        <ul className="org-children">
          {node.children.map((c) => (
            <Branch key={c.group.slug} node={c} depth={depth + 1} collapsedSet={collapsedSet} onToggle={onToggle} onOpen={onOpen} />
          ))}
        </ul>
      )}
    </li>
  );
}

/*
 * Construit l'arbre à partir de la liste de l'API (déjà dans l'ordre des rangs).
 * Un parent absent ou une boucle remet le niveau au sommet.
 */
function buildTree(groups) {
  const bySlug = new Map(groups.map((g) => [g.slug, { group: g, children: [] }]));
  const roots = [];
  for (const g of groups) {
    const node = bySlug.get(g.slug);
    let parent = g.parent ? bySlug.get(g.parent) : null;
    // Boucle : on remonte les ancêtres ; si l'on retombe sur soi, on reste à la racine
    for (let p = g.parent, guard = 0; p && guard < 50; guard++) {
      if (p === g.slug) {
        parent = null;
        break;
      }
      p = bySlug.get(p)?.group.parent;
    }
    (parent ? parent.children : roots).push(node);
  }
  return roots;
}

/* Glisser pour parcourir l'organigramme (souris) ; un vrai clic reste un clic */
function useDragScroll(ref) {
  useEffect(() => {
    const el = ref.current;
    if (!el) return undefined;
    let start = null;
    let dragged = false;
    const down = (e) => {
      if (e.pointerType !== "mouse" || e.button !== 0) return;
      start = { x: e.clientX, y: e.clientY, left: el.scrollLeft, top: el.scrollTop };
      dragged = false;
    };
    const move = (e) => {
      if (!start) return;
      const dx = e.clientX - start.x;
      const dy = e.clientY - start.y;
      if (!dragged && Math.hypot(dx, dy) < DRAG_THRESHOLD) return;
      if (!dragged) {
        dragged = true;
        el.classList.add("is-dragging");
      }
      el.scrollLeft = start.left - dx;
      el.scrollTop = start.top - dy;
    };
    const up = () => {
      start = null;
      el.classList.remove("is-dragging");
    };
    const click = (e) => {
      if (dragged) {
        e.preventDefault();
        e.stopPropagation();
        dragged = false;
      }
    };
    el.addEventListener("pointerdown", down);
    window.addEventListener("pointermove", move);
    window.addEventListener("pointerup", up);
    el.addEventListener("click", click, true);
    return () => {
      el.removeEventListener("pointerdown", down);
      window.removeEventListener("pointermove", move);
      window.removeEventListener("pointerup", up);
      el.removeEventListener("click", click, true);
    };
  }, [ref]);
}

/* Ordre des niveaux du sommet vers la base (parcours en profondeur de l'arbre) */
function flatten(nodes, out = []) {
  for (const n of nodes) {
    out.push(n.group);
    flatten(n.children, out);
  }
  return out;
}

/*
 * Pyramide des instances, du sommet à la base, comme le schéma officiel du Réseau.
 * Chaque étage mène à son cadre dans l'organigramme détaillé.
 */
function Pyramid({ groups, onSelect }) {
  const { t } = useTranslation();
  const n = groups.length;
  if (n < 2) return null;
  // Largeurs (en %) des bords haut et bas de chaque étage : de 14 % au sommet à 100 % à la base
  const width = (i) => (i === 0 ? 14 : 30 + (70 * i) / n);
  return (
    <nav className="org-pyramid" aria-label={t("team.pyramid")}>
      <ol className="org-pyramid__tiers">
        {groups.map((g, i) => {
          const top = (100 - width(i)) / 2;
          const bottom = (100 - width(i + 1)) / 2;
          return (
            <li key={g.slug} className="org-pyramid__tier" data-tier={Math.min(i, 4)} style={{ clipPath: `polygon(${top}% 0, ${100 - top}% 0, ${100 - bottom}% 100%, ${bottom}% 100%)` }}>
              <button type="button" onClick={() => onSelect(g.slug)}>
                <span className="org-pyramid__title">{g.title}</span>
                {g.members.length > 0 && <span className="org-pyramid__count">{t("team.members", { count: g.members.length })}</span>}
              </button>
            </li>
          );
        })}
      </ol>
    </nav>
  );
}

/* Organigramme en arbre : du sommet vers les branches, traits de plus en plus fins à chaque niveau */
export default function OrgChartPage() {
  const { t } = useTranslation();
  const { data: groups, error, loading, retry } = useApi("/team");
  const [open, setOpen] = useState(null);
  // manualZoom = null : l'organigramme s'ajuste à la largeur de la page (fitZoom)
  const [manualZoom, setManualZoom] = useState(null);
  const [fitZoom, setFitZoom] = useState(1);
  const zoom = manualZoom ?? fitZoom;
  const treeRef = useRef(null);
  const [collapsed, setCollapsed] = useState(() => new Set());
  const viewportRef = useRef(null);

  const tree = useMemo(() => buildTree(groups ?? []), [groups]);
  const levels = useMemo(() => flatten(tree), [tree]);

  // Clic sur un étage de la pyramide : ouvre la branche si besoin et amène le cadre à l'écran
  const select = (slug) => {
    setCollapsed(new Set());
    requestAnimationFrame(() => {
      const card = document.getElementById(`org-${slug}`)?.closest(".org-group");
      if (!card) return;
      card.scrollIntoView({ behavior: "smooth", block: "center", inline: "center" });
      card.classList.remove("is-flash");
      void card.offsetWidth;
      card.classList.add("is-flash");
    });
  };
  const hasContent = (groups ?? []).some((g) => g.members?.length);

  useDragScroll(viewportRef);

  // Échelle qui fait tenir l'arbre dans la largeur disponible (jamais au-delà de 100 %)
  const measure = useCallback(() => {
    const viewport = viewportRef.current;
    const treeEl = treeRef.current;
    if (!viewport || !treeEl) return;
    const previous = treeEl.style.zoom;
    treeEl.style.zoom = "1";
    const natural = treeEl.scrollWidth;
    treeEl.style.zoom = previous;
    const styles = getComputedStyle(viewport);
    const available = viewport.clientWidth - parseFloat(styles.paddingLeft) - parseFloat(styles.paddingRight);
    const next = natural > available ? Math.max(ZOOM_MIN, Math.floor((available / natural) * 100) / 100) : 1;
    setFitZoom((z) => (Math.abs(z - next) < 0.005 ? z : next));
  }, []);

  useLayoutEffect(measure, [tree, collapsed, measure]);
  useEffect(() => {
    const viewport = viewportRef.current;
    if (!viewport || typeof ResizeObserver === "undefined") return undefined;
    const observer = new ResizeObserver(measure);
    observer.observe(viewport);
    return () => observer.disconnect();
  }, [measure, hasContent]);

  // Zoom manuel plus grand que la page : l'arbre reste centré, on le parcourt en glissant
  useLayoutEffect(() => {
    const el = viewportRef.current;
    if (el) el.scrollLeft = (el.scrollWidth - el.clientWidth) / 2;
  }, [zoom, tree]);

  const toggle = (slug) =>
    setCollapsed((s) => {
      const next = new Set(s);
      if (next.has(slug)) next.delete(slug);
      else next.add(slug);
      return next;
    });
  const changeZoom = (delta) => setManualZoom(Math.round(Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, zoom + delta)) * 100) / 100);

  return (
    <SitePage slug="organigramme" crumbs={[{ label: t("nav.network") }]}>
      <section className="section section--mist org-section">
        <div className="container">
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : loading ? (
            <SkeletonGrid variant="partner" count={4} />
          ) : !hasContent ? (
            <EmptyState text={t("team.empty")} />
          ) : (
            <>
              <Pyramid groups={levels} onSelect={select} />
              <div className="org-toolbar">
                <p className="org-toolbar__hint">
                  <Icon name="hand" size={16} /> {t("team.hint")}
                </p>
                <div className="org-toolbar__zoom" role="group" aria-label={`${t("team.zoomOut")} / ${t("team.zoomIn")}`}>
                  <button type="button" className="icon-btn icon-btn--sm" onClick={() => changeZoom(-ZOOM_STEP)} disabled={zoom <= ZOOM_MIN} aria-label={t("team.zoomOut")}>
                    <span aria-hidden="true">−</span>
                  </button>
                  <button type="button" className="org-toolbar__level" onClick={() => setManualZoom(null)} aria-label={t("team.reset")}>
                    {Math.round(zoom * 100)} %
                  </button>
                  <button type="button" className="icon-btn icon-btn--sm" onClick={() => changeZoom(ZOOM_STEP)} disabled={zoom >= ZOOM_MAX} aria-label={t("team.zoomIn")}>
                    <span aria-hidden="true">+</span>
                  </button>
                </div>
              </div>
              <div className="org-viewport" ref={viewportRef}>
                <ul className="org-tree" ref={treeRef} style={{ zoom }}>
                  {tree.map((node) => (
                    <Branch key={node.group.slug} node={node} depth={0} collapsedSet={collapsed} onToggle={toggle} onOpen={setOpen} />
                  ))}
                </ul>
              </div>
            </>
          )}
        </div>
      </section>
      <MemberDialog key={open?.id} member={open} onClose={() => setOpen(null)} />
    </SitePage>
  );
}
