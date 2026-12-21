/* Les 14 régions du Sénégal (ordre alphabétique des identifiants, comme l'API) */
export const REGION_NAMES = {
  dakar: "Dakar",
  diourbel: "Diourbel",
  fatick: "Fatick",
  kaffrine: "Kaffrine",
  kaolack: "Kaolack",
  kedougou: "Kédougou",
  kolda: "Kolda",
  louga: "Louga",
  matam: "Matam",
  "saint-louis": "Saint-Louis",
  sedhiou: "Sédhiou",
  tambacounda: "Tambacounda",
  thies: "Thiès",
  ziguinchor: "Ziguinchor",
};

export const REGION_SLUGS = Object.keys(REGION_NAMES);

/* Catégories d'actualités reconnues par l'API (?category=) */
export const NEWS_CATEGORIES = ["terrain", "plaidoyer", "formations", "evenements", "communiques", "portraits"];
