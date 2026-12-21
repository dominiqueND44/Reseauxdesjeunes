/*
 * Données de démonstration des collections (même format que l'API Laravel) :
 * associations membres, agenda, documents, albums photos, vidéos, revue de presse, offres.
 * Elles ne servent que sans API ; le contenu réel se saisit dans l'administration.
 */

/* Date « YYYY-MM-DD » à n jours d'aujourd'hui (l'agenda de démonstration reste à jour) */
function day(offset) {
  const d = new Date();
  d.setDate(d.getDate() + offset);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
}

export const associations = [
  {
    slug: "jeunes-solidaires-kolda",
    name: "Jeunes solidaires de Kolda",
    logo: null,
    region: { slug: "kolda", name: "Kolda" },
    description: { fr: "Association de jeunes engagés dans les causeries communautaires.", en: "Youth association running community talks." },
    url: null,
  },
  {
    slug: "cellule-thies",
    name: "Cellule régionale de Thiès",
    logo: null,
    region: { slug: "thies", name: "Thiès" },
    description: null,
    url: null,
  },
];

export const events = [
  {
    slug: "forum-regional-kolda",
    title: { fr: "Forum régional des jeunes de Kolda", en: "Kolda regional youth forum" },
    startDate: day(12),
    endDate: day(13),
    time: "9 h - 17 h",
    place: "Kolda",
    region: { slug: "kolda", name: "Kolda" },
    summary: { fr: "Deux jours d'échanges sur l'abandon des MGF et des mariages d'enfants.", en: "Two days of discussion on ending FGM and child marriage." },
    body: { fr: "Programme détaillé à venir.", en: "Detailed programme coming soon." },
    image: null,
    tone: "green",
    registrationUrl: null,
  },
  {
    slug: "formation-points-focaux",
    title: { fr: "Formation des points focaux", en: "Focal point training" },
    startDate: day(30),
    endDate: null,
    time: null,
    place: "Dakar",
    region: { slug: "dakar", name: "Dakar" },
    summary: null,
    body: null,
    image: null,
    tone: "yellow",
    registrationUrl: null,
  },
  {
    slug: "journee-tolerance-zero",
    title: { fr: "Journée internationale de tolérance zéro", en: "International Day of Zero Tolerance" },
    startDate: day(-40),
    endDate: null,
    time: null,
    place: null,
    region: null,
    summary: { fr: "Mobilisation dans les 14 régions.", en: "Mobilisation in all 14 regions." },
    body: null,
    image: null,
    tone: "red",
    registrationUrl: null,
  },
];

export const documents = [
  {
    slug: "rapport-annuel",
    title: { fr: "Rapport annuel d'activités", en: "Annual activity report" },
    type: "rapport",
    typeLabel: { fr: "Rapport", en: "Report" },
    date: "2026-03-01",
    summary: { fr: "Les actions du Réseau dans les 14 régions.", en: "The Network's work in all 14 regions." },
    file: null,
    size: 1258291,
    cover: null,
  },
  {
    slug: "guide-causeries",
    title: { fr: "Guide d'animation des causeries", en: "Community talk facilitation guide" },
    type: "guide",
    typeLabel: { fr: "Guide", en: "Guide" },
    date: null,
    summary: null,
    file: null,
    size: 524288,
    cover: null,
  },
];

export const albums = [
  {
    slug: "caravane-sedhiou",
    title: { fr: "Caravane de sensibilisation à Sédhiou", en: "Awareness caravan in Sédhiou" },
    date: "2026-04-22",
    description: { fr: "Causeries et marches dans les villages.", en: "Talks and walks in the villages." },
    cover: null,
    photos: [
      { image: null, caption: { fr: "Départ de la caravane", en: "The caravan sets off" } },
      { image: null, caption: { fr: "Causerie avec les mères", en: "Talk with mothers" } },
      { image: null, caption: null },
    ],
  },
];

export const videos = [];

export const pressArticles = [];

