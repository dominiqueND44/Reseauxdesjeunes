/*
 * Données de démonstration servies avec le même format que l'API Laravel.
 * Module chargé à la demande (import dynamique) : il ne pèse pas dans le site branché sur l'API.
 */
import * as mock from "../mocks/data.js";
import * as network from "../mocks/network.js";
import * as coll from "../mocks/collections.js";
import { sitePages } from "../mocks/pages.js";
import { REGION_NAMES } from "../data/regions.js";
import { ApiError, localize } from "./client.js";

/* ---------- Données de démonstration (même format que l'API) ---------- */

const notFound = () => {
  throw new ApiError(404, "Introuvable");
};

const newsCard = ({ categoryKey: _c, regionSlug: _r, body: _b, project: _p, ...n }) => ({ image: null, ...n });
const projectCard = ({ regions: _r, description: _d, target: _t, results: _res, startDate: _s, endDate: _e, featured: _f, ...p }) => ({
  image: null,
  ...p,
});

/* Page de démonstration : l'accueil garde ses blocs de démonstration, les autres viennent de mocks/pages.js */
function mockPage(slug) {
  const page = sitePages[slug] ?? notFound();
  return slug === "accueil" ? { ...page, blocks: mock.homePage.blocks } : page;
}

/* Recherche de démonstration : titres et résumés, sans accents ni majuscules */
function mockSearch(q, lang, limit = 30) {
  const fold = (s) => String(s ?? "").normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();
  const needle = fold(q.trim());
  if (needle.length < 2) return [];
  const tr = (v) => localize(v, lang);
  const sources = [
    ...mock.news.map((n) => ({ type: "news", title: n.title, excerpt: n.excerpt, path: `actualites/${n.slug}`, date: n.date })),
    ...mock.projects.map((p) => ({ type: "project", title: p.title, excerpt: p.summary, path: `nos-actions/projets/${p.slug}`, date: null })),
    ...mock.domains.map((d) => ({ type: "domain", title: d.title, excerpt: null, path: `nos-actions/domaines/${d.slug}`, date: null })),
    ...network.policies.map((p) => ({ type: "policy", title: p.title, excerpt: p.summary, path: `le-reseau/nos-politiques/${p.slug}`, date: p.updatedAt })),
    ...Object.values(sitePages).map((p) => ({ type: "page", title: p.hero.title, excerpt: p.hero.text, path: p.path, date: null })),
    ...coll.documents.map((d) => ({ type: "document", title: d.title, excerpt: d.summary, path: "ressources/documents", date: d.date })),
    ...coll.events.map((e) => ({ type: "event", title: e.title, excerpt: e.summary, path: `actualites/agenda/${e.slug}`, date: e.startDate })),
  ];
  return sources
    .map((r) => ({ ...r, title: tr(r.title), excerpt: tr(r.excerpt) || null }))
    .map((r) => ({ r, inTitle: fold(r.title).includes(needle), inText: fold(r.excerpt).includes(needle) }))
    .filter((x) => x.inTitle || x.inText)
    .sort((a, b) => Number(b.inTitle) - Number(a.inTitle) || String(b.r.date ?? "").localeCompare(String(a.r.date ?? "")))
    .slice(0, limit)
    .map((x) => x.r);
}

export function mockFor(path, lang) {
  const [route, query = ""] = path.split("?");
  const params = new URLSearchParams(query);
  const limit = Number(params.get("limit")) || undefined;
  const [, base, slug] = route.split("/");
  const today = new Date().toISOString().slice(0, 10);

  switch (base) {
    case "settings":
      return mock.settings;
    case "pages": {
      if (slug) return mockPage(slug);
      const wanted = (params.get("path") ?? "").replace(/^\/+|\/+$/g, "").replace(/^(fr|en)(\/|$)/, "");
      const found = Object.values(sitePages).find((p) => p.path === wanted);
      return found ? mockPage(found.slug) : notFound();
    }
    case "associations": {
      const region = params.get("region");
      return coll.associations.filter((a) => !region || a.region?.slug === region);
    }
    case "events": {
      const card = ({ body: _b, ...e }) => e;
      if (slug) {
        const e = coll.events.find((x) => x.slug === slug) ?? notFound();
        return { ...card(e), body: e.body ?? null };
      }
      const when = params.get("when");
      const ends = (e) => e.endDate || e.startDate;
      let items = [...coll.events];
      if (when === "upcoming") items = items.filter((e) => ends(e) >= today).sort((a, b) => a.startDate.localeCompare(b.startDate));
      else items = items.filter((e) => when !== "past" || ends(e) < today).sort((a, b) => b.startDate.localeCompare(a.startDate));
      return items.slice(0, limit).map(card);
    }
    case "documents": {
      const type = params.get("type");
      return coll.documents.filter((d) => !type || d.type === type).slice(0, limit);
    }
    case "albums": {
      if (slug) {
        const a = coll.albums.find((x) => x.slug === slug) ?? notFound();
        const { cover: _c, ...rest } = a;
        return rest;
      }
      return coll.albums.map((a) => ({ slug: a.slug, title: a.title, date: a.date, cover: a.cover ?? a.photos[0]?.image ?? null, count: a.photos.length }));
    }
    case "videos":
      return coll.videos.slice(0, limit);
    case "press-articles":
      return coll.pressArticles.slice(0, limit);
    case "search":
      return mockSearch(params.get("q") ?? "", lang, limit);
    case "policies": {
      const card = ({ body: _b, ...p }) => p;
      if (slug) {
        const p = network.policies.find((x) => x.slug === slug) ?? notFound();
        return { ...card(p), body: p.body ?? null };
      }
      return network.policies.map(card);
    }
    case "focal-points":
      return mock.regions
        .filter((r) => r.focalPoint)
        .map((r) => ({
          region: { slug: r.slug, name: REGION_NAMES[r.slug] },
          name: r.focalPoint,
          photo: null,
          bio: null,
          phone: null,
          email: null,
        }));
    case "team":
      return network.team;
    case "news": {
      if (slug) {
        const n = mock.news.find((x) => x.slug === slug) ?? notFound();
        const project = mock.projects.find((p) => p.slug === n.project);
        return {
          ...newsCard(n),
          body: n.body ?? n.excerpt,
          project: project ? { slug: project.slug, title: project.title } : null,
          regionSlug: n.regionSlug ?? null,
        };
      }
      const category = params.get("category");
      const region = params.get("region");
      return [...mock.news]
        .sort((a, b) => b.date.localeCompare(a.date))
        .filter((n) => (!category || n.categoryKey === category) && (!region || n.regionSlug === region))
        .slice(0, limit)
        .map(newsCard);
    }
    case "domains":
      if (slug) {
        const d = mock.domains.find((x) => x.slug === slug) ?? notFound();
        return { description: null, ...d };
      }
      return mock.domains;
    case "projects": {
      if (slug) {
        const p = mock.projects.find((x) => x.slug === slug) ?? notFound();
        return {
          ...projectCard(p),
          description: p.description ?? null,
          target: p.target ?? null,
          results: p.results ?? null,
          startDate: p.startDate ?? null,
          endDate: p.endDate ?? null,
          regions: (p.regions ?? []).map((s) => ({ slug: s, name: REGION_NAMES[s] })),
        };
      }
      const status = params.get("status");
      const featured = params.get("featured") === "1";
      return mock.projects
        .filter((p) => (!status || p.status === status) && (!featured || p.featured !== false))
        .slice(0, limit)
        .map(projectCard);
    }
    case "regions": {
      if (slug) {
        if (!REGION_NAMES[slug]) notFound();
        const r = mock.regions.find((x) => x.slug === slug);
        return {
          slug,
          name: REGION_NAMES[slug],
          focalPoint: r?.focalPoint ?? null,
          focalPointPhoto: null,
          focalPointBio: null,
          focalPointPhone: null,
          focalPointEmail: null,
          description: null,
          projects: mock.projects.filter((p) => p.regions?.includes(slug)).map(projectCard),
          news: mock.news.filter((n) => n.regionSlug === slug).map(newsCard),
        };
      }
      return mock.regions;
    }
    case "partners":
      return mock.partners;
    case "social-posts": {
      // Les plus récentes de chaque réseau (perNetwork), puis mélangées par date, comme l'API
      const perNetwork = Number(params.get("perNetwork")) || undefined;
      const sorted = [...mock.socialPosts].sort((a, b) => b.date.localeCompare(a.date));
      const seen = {};
      const picked = perNetwork ? sorted.filter((p) => (seen[p.network] = (seen[p.network] ?? 0) + 1) <= perNetwork) : sorted;
      return picked.slice(0, limit).map((p) => ({ image: null, url: null, mediaType: "image", publishedAt: `${p.date}T10:00:00Z`, ...p }));
    }
    default:
      return notFound();
  }
}

