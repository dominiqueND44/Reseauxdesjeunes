/*
 * Données de démonstration.
 * Elles suivent exactement le format que renverra l'API Laravel, pour que le site
 * fonctionne avant que le back-office existe. Les textes définitifs, photos et logos
 * viendront du ZIP fourni par la cellule communication, puis du back-office.
 * Un champ { fr, en } est traduisible : sans version anglaise, le français s'affiche.
 * Champs internes (non renvoyés tels quels) : categoryKey, regionSlug, project (slug), regions (slugs).
 */

export const settings = {
  site: {
    name: "RJPAMGF/ME",
    fullName: {
      fr: "Réseau des Jeunes pour la Promotion de l'Abandon des MGF et des Mariages d'Enfants",
      en: "Youth Network for the Promotion of the Abandonment of FGM and Child Marriage",
    },
    slogan: {
      fr: "Avec les Jeunes, pour un Sénégal sans mariage d'enfants, ni MGF",
      en: "With young people, for a Senegal free of child marriage and FGM",
    },
  },
  contact: {
    address: "Ouest Foire, Cité Issa Rokhoulaye N/2, Dakar, Sénégal",
    phone: "+221 77 579 01 19",
    email: "contact@reseaudesjeunes-mgf-me.org",
    whatsapp: "221775790119",
  },
  /* Images de fond des bandeaux verts (null = étoile décorative) ; opacity en % */
  banners: { default: null, "le-reseau": null, "nos-actions": null, actualites: null, ressources: null, "s-engager": null, contact: null, "besoin-d-aide": null, opacity: 20 },
  /* Pied de page (Réglages > Pied de page) ; links vide = rubriques du menu, ctaTitle null = slogan */
  footer: {
    about: {
      fr: "Réseau de jeunes engagés dans les 14 régions du Sénégal pour l'abandon des mutilations génitales féminines et des mariages d'enfants.",
      en: "A network of young people in Senegal's 14 regions working to end female genital mutilation and child marriage.",
    },
    ctaTitle: null,
    ctaButton: { label: { fr: "S'engager", en: "Get involved" }, path: "s-engager" },
    logo: null,
    linksTitle: { fr: "Liens rapides", en: "Quick links" },
    links: [],
    contactTitle: { fr: "Contact", en: "Contact" },
    followTitle: { fr: "Suivez-nous", en: "Follow us" },
    help: { label: { fr: "Besoin d'aide ?", en: "Need help?" }, path: "besoin-d-aide" },
    copyright: { fr: `© ${new Date().getFullYear()} RJPAMGF/ME. Tous droits réservés.`, en: `© ${new Date().getFullYear()} RJPAMGF/ME. All rights reserved.` },
    legalLinks: [
      { label: { fr: "Mentions légales", en: "Legal notice" }, path: "mentions-legales" },
      { label: { fr: "Confidentialité", en: "Privacy" }, path: "confidentialite" },
      { label: { fr: "Cookies", en: "Cookies" }, path: "cookies" },
      { label: { fr: "Conditions d'utilisation", en: "Terms of use" }, path: "conditions-utilisation" },
    ],
  },
  help: { quickExitUrl: "https://www.google.com/search?q=m%C3%A9t%C3%A9o+dakar" },
  press: { name: null, email: "contact@reseaudesjeunes-mgf-me.org", phone: null },
  seo: { defaultImage: null },
  socials: [
    { network: "facebook", label: "Facebook", url: "https://www.facebook.com/RJMGF" },
    { network: "instagram", label: "Instagram", url: "https://www.instagram.com/reseaudesjeunes_mgf_me/" },
    { network: "x", label: "X", url: "https://x.com/reseau_MGF_ME" },
    { network: "linkedin", label: "LinkedIn", url: "https://www.linkedin.com/in/r%C3%A9seau-des-jeunes-contre-les-mgf-et-me-074883181/" },
  ],
  menu: [
    { label: { fr: "Accueil", en: "Home" }, path: "" },
    {
      label: { fr: "Le Réseau", en: "The Network" },
      path: "le-reseau",
      children: [
        { label: { fr: "Qui sommes-nous", en: "Who we are" }, path: "le-reseau/qui-sommes-nous" },
        { label: { fr: "Organigramme", en: "Organisation chart" }, path: "le-reseau/organigramme" },
        { label: { fr: "Présence nationale", en: "National presence" }, path: "le-reseau/presence-nationale" },
        { label: { fr: "Associations membres", en: "Member associations" }, path: "le-reseau/associations-membres" },
        { label: { fr: "Nos approches", en: "Our approaches" }, path: "le-reseau/nos-approches" },
        { label: { fr: "Nos politiques", en: "Our policies" }, path: "le-reseau/nos-politiques" },
        { label: { fr: "Partenaires", en: "Partners" }, path: "le-reseau/partenaires" },
      ],
    },
    {
      label: { fr: "Nos actions", en: "Our work" },
      path: "nos-actions",
      children: [
        { label: { fr: "Domaines d'intervention", en: "Areas of work" }, path: "nos-actions/domaines" },
        { label: { fr: "Projets en cours", en: "Current projects" }, path: "nos-actions/projets-en-cours" },
        { label: { fr: "Projets réalisés", en: "Completed projects" }, path: "nos-actions/projets-realises" },
      ],
    },
    {
      label: { fr: "Actualités", en: "News" },
      path: "actualites",
      children: [
        { label: { fr: "Articles", en: "Articles" }, path: "actualites" },
        { label: { fr: "Agenda", en: "Events" }, path: "actualites/agenda" },
        { label: { fr: "Communiqués", en: "Press releases" }, path: "actualites/communiques" },
        { label: { fr: "Réseaux sociaux", en: "Social media" }, path: "actualites/reseaux-sociaux" },
      ],
    },
    {
      label: { fr: "Ressources", en: "Resources" },
      path: "ressources",
      children: [
        { label: { fr: "Documents", en: "Documents" }, path: "ressources/documents" },
        { label: { fr: "Photos", en: "Photos" }, path: "ressources/photos" },
        { label: { fr: "Vidéos", en: "Videos" }, path: "ressources/videos" },
        { label: { fr: "Espace presse", en: "Press area" }, path: "ressources/presse" },
      ],
    },
    {
      label: { fr: "S'engager", en: "Get involved" },
      path: "s-engager",
    },
    { label: { fr: "Contact", en: "Contact" }, path: "contact" },
  ],
};

/* Page d'accueil : suite de blocs, chacun modifiable, déplaçable et masquable dans le back-office */
export const homePage = {
  slug: "accueil",
  seo: {
    title: { fr: "Accueil", en: "Home" },
    description: settings.site.slogan,
  },
  blocks: [
    {
      id: "b1",
      type: "hero",
      data: {
        eyebrow: { fr: "Depuis mai 2015, dans les 14 régions", en: "Since May 2015, in all 14 regions" },
        title: {
          fr: "Avec les Jeunes, pour un Sénégal sans mariage d'enfants, ni MGF",
          en: "With young people, for a Senegal free of child marriage and FGM",
        },
        highlight: { fr: "Avec les Jeunes", en: "With young people" },
        text: {
          fr: "D'ici 2030, le Réseau contribue à l'élimination des mutilations génitales féminines et des mariages d'enfants, pour les droits des femmes et des filles, avec des jeunes citoyens engagés.",
          en: "By 2030, the Network works to end female genital mutilation and child marriage, for the rights of women and girls, with engaged young citizens.",
        },
        primary: { label: { fr: "Découvrir nos actions", en: "Discover our work" }, path: "nos-actions/domaines" },
        secondary: { label: { fr: "S'engager avec nous", en: "Get involved" }, path: "s-engager" },
        image: null,
        badge: { value: "2030", text: { fr: "Objectif : zéro MGF, zéro mariage d'enfants", en: "Goal: zero FGM, zero child marriage" } },
      },
    },
    { id: "b10", type: "partners", data: { eyebrow: { fr: "Ils nous soutiennent", en: "They support us" }, title: { fr: "Partenaires et collaborateurs", en: "Partners and collaborators" } } },
    {
      id: "b2",
      type: "values",
      data: {
        eyebrow: { fr: "Vision et valeurs", en: "Vision and values" },
        title: { fr: "Ce qui nous rassemble", en: "What brings us together" },
        text: {
          fr: "Né en mai 2015 à Dakar de la volonté de jeunes engagés, enregistré en 2016, le Réseau fédère aujourd'hui 31 associations membres. Il agit dans les 14 régions du Sénégal, à travers des cellules régionales animées par des points focaux.",
          en: "Founded in May 2015 in Dakar by committed young people and registered in 2016, the Network now brings together 31 member associations. It works in all 14 regions of Senegal through regional units led by focal points.",
        },
        objectivesTitle: { fr: "Nos objectifs", en: "Our objectives" },
        objectives: [
          { text: { fr: "Contribuer à l'élimination des MGF et des mariages d'enfants d'ici 2030.", en: "Help end FGM and child marriage by 2030." } },
          { text: { fr: "Mobiliser et former les jeunes comme acteurs du changement social.", en: "Mobilise and train young people as agents of social change." } },
          { text: { fr: "Promouvoir les droits, la santé et l'autonomie des femmes et des filles.", en: "Promote the rights, health and empowerment of women and girls." } },
          { text: { fr: "Dialoguer avec les familles, les leaders religieux et coutumiers et les autorités.", en: "Engage families, religious and traditional leaders and authorities." } },
        ],
        items: [
          {
            icon: "people",
            image: null,
            title: { fr: "Ensemble vers un changement social", en: "Together towards social change" },
            text: {
              fr: "Des jeunes, des familles, des leaders religieux et coutumiers qui avancent ensemble.",
              en: "Young people, families, religious and traditional leaders moving forward together.",
            },
          },
          {
            icon: "balance",
            image: null,
            title: { fr: "La vision d'une société égalitaire", en: "The vision of an equal society" },
            text: {
              fr: "Une société où chaque fille grandit libre, protégée et respectée dans ses droits.",
              en: "A society where every girl grows up free, protected and respected in her rights.",
            },
          },
          {
            icon: "heart",
            image: null,
            title: { fr: "Au cœur de nos actions", en: "At the heart of our work" },
            text: {
              fr: "La dignité, la justice et l'éducation des filles guident chacune de nos interventions.",
              en: "Dignity, justice and girls' education guide every one of our actions.",
            },
          },
          {
            icon: "calendar",
            image: null,
            title: { fr: "Depuis 2015", en: "Since 2015" },
            text: {
              fr: "Créé en mai 2015 à Dakar, enregistré en 2016, le Réseau agit aujourd'hui dans tout le pays.",
              en: "Founded in May 2015 in Dakar and registered in 2016, the Network now works across the country.",
            },
          },
        ],
      },
    },
    {
      id: "b3",
      type: "key_figures",
      data: {
        title: { fr: "Le Réseau en chiffres", en: "The Network in figures" },
        items: [
          { value: 14, label: { fr: "régions couvertes", en: "regions covered" } },
          { value: 31, label: { fr: "associations membres", en: "member associations" } },
          { value: 18, label: { fr: "projets menés", en: "projects carried out" } },
          { value: 13, label: { fr: "domaines d'intervention", en: "areas of work" } },
        ],
      },
    },
    { id: "b5", type: "domains", data: { title: { fr: "Nos domaines d'intervention", en: "Our areas of work" }, text: { fr: "Les thématiques sur lesquelles le Réseau agit, avec les jeunes et les communautés.", en: "The issues the Network works on, with young people and communities." } } },
    { id: "b6", type: "featured_projects", data: { eyebrow: { fr: "Projets", en: "Projects" }, title: { fr: "Projets à la une", en: "Featured projects" }, text: { fr: "Des projets menés avec nos partenaires pour les droits des filles et des femmes.", en: "Projects carried out with our partners for the rights of girls and women." } } },
    {
      id: "b7",
      type: "map",
      data: {
        eyebrow: { fr: "Présence nationale", en: "National presence" },
        title: { fr: "Présent dans les 14 régions du Sénégal", en: "Present in all 14 regions of Senegal" },
        text: {
          fr: "Chaque région est animée par une cellule régionale et un point focal, en lien avec les Inspections régionales de la Jeunesse.",
          en: "Each region is led by a regional unit and a focal point, working with the regional Youth Inspectorates.",
        },
      },
    },
    { id: "b4", type: "latest_news", data: { eyebrow: { fr: "Actualités", en: "News" }, title: { fr: "Dernières nouvelles du terrain", en: "Latest news from the field" }, text: { fr: "Formations, causeries, plaidoyer : l'action du Réseau au plus près des communautés, dans les 14 régions.", en: "Training, community talks, advocacy: the Network's work close to communities across the 14 regions." }, limit: 3 } },
    {
      id: "b8",
      type: "president",
      data: {
        eyebrow: { fr: "Mot de la présidente", en: "Word from the President" },
        name: "Ndeye Farma NDAO",
        role: { fr: "Présidente du Réseau", en: "President of the Network" },
        quote: {
          fr: "Derrière chaque chiffre, il y a une vie. Ensemble, faisons en sorte que ces pratiques n'aient plus leur place dans nos communautés.",
          en: "Behind every figure there is a life. Together, let us make sure these practices no longer have a place in our communities.",
        },
        photo: null,
      },
    },
    { id: "b9", type: "social_feed", data: { eyebrow: { fr: "Réseaux sociaux", en: "Social media" }, title: { fr: "Le Réseau en direct", en: "The Network live" }, limit: 6 } },
    {
      id: "b11",
      type: "project_idea",
      data: {
        eyebrow: { fr: "Contact", en: "Contact" },
        title: { fr: "Une idée de projet ? Parlons-en", en: "A project idea? Let's talk" },
        text: { fr: "Contactez-nous via le formulaire ci-dessous.", en: "Contact us using the form below." },
        success: { fr: "Merci. Nous vous recontacterons rapidement !", en: "Thank you. We will get back to you shortly!" },
      },
    },
    {
      id: "b12",
      type: "newsletter",
      data: {
        title: { fr: "Restez informé·e", en: "Stay informed" },
        text: { fr: "Recevez les actualités du Réseau et les dates des grandes campagnes.", en: "Receive the Network's news and the dates of major campaigns." },
        success: { fr: "Merci, votre inscription est enregistrée.", en: "Thank you, you are subscribed." },
      },
    },
  ],
};

export const news = [
  {
    slug: "6-fevrier-tolerance-zero",
    title: { fr: "6 février : les jeunes mobilisés pour la tolérance zéro aux MGF", en: "6 February: young people mobilised for zero tolerance of FGM" },
    excerpt: {
      fr: "Causeries, émissions radio et marches de sensibilisation dans plusieurs régions à l'occasion de la Journée internationale.",
      en: "Talks, radio shows and awareness walks in several regions for the International Day.",
    },
    date: "2026-02-06",
    category: { fr: "Événements", en: "Events" },
    categoryKey: "evenements",
    region: "Kolda",
    regionSlug: "kolda",
    tone: "red",
    body: {
      fr: "À l'occasion de la Journée internationale de la tolérance zéro à l'égard des mutilations génitales féminines, les cellules régionales du Réseau ont organisé des causeries, des émissions radio et des marches de sensibilisation.\n\nÀ Kolda, plus de deux cents jeunes ont pris part aux activités, aux côtés des leaders religieux et coutumiers.",
      en: "For the International Day of Zero Tolerance for Female Genital Mutilation, the Network's regional units held talks, radio shows and awareness walks.\n\nIn Kolda, more than two hundred young people took part, alongside religious and traditional leaders.",
    },
  },
  {
    slug: "points-focaux-formation",
    title: { fr: "Renforcement des capacités des points focaux régionaux", en: "Capacity building for regional focal points" },
    excerpt: {
      fr: "Les cellules régionales se forment au plaidoyer communautaire et au principe « Ne pas nuire ».",
      en: "Regional units train in community advocacy and the « Do no harm » principle.",
    },
    date: "2026-03-18",
    category: { fr: "Formations", en: "Training" },
    categoryKey: "formations",
    region: "Dakar",
    regionSlug: "dakar",
    tone: "green",
  },
  {
    slug: "dambe-fund-sedhiou-kolda",
    title: { fr: "Dambé Fund Sahel : activités communautaires à Sédhiou et Kolda", en: "Dambé Fund Sahel: community activities in Sédhiou and Kolda" },
    excerpt: {
      fr: "Dialogues intergénérationnels avec les familles, les leaders religieux et coutumiers.",
      en: "Intergenerational dialogues with families, religious and traditional leaders.",
    },
    date: "2026-04-22",
    category: { fr: "Terrain", en: "Field" },
    categoryKey: "terrain",
    region: "Sédhiou",
    regionSlug: "sedhiou",
    tone: "yellow",
    project: "dambe-funds-sahel",
  },
];

export const domains = [
  { slug: "egalite-des-genres", icon: "balance", title: { fr: "Égalité des genres", en: "Gender equality" } },
  { slug: "lutte-contre-les-vbg", icon: "shield", title: { fr: "Lutte contre les VBG", en: "Fighting gender-based violence" } },
  { slug: "autonomisation", icon: "spark", title: { fr: "Autonomisation des femmes et des filles", en: "Empowering women and girls" } },
  { slug: "sante-mere-enfant", icon: "heart", title: { fr: "Santé mère / enfant", en: "Mother and child health" } },
  { slug: "abandon-mgf-mariages-enfants", icon: "hand", title: { fr: "Abandon des MGF et des mariages d'enfants", en: "Ending FGM and child marriage" } },
  { slug: "engagement-des-jeunes", icon: "megaphone", title: { fr: "Engagement des jeunes", en: "Youth engagement" } },
  { slug: "participation-decisions", icon: "people", title: { fr: "Participation aux prises de décision", en: "Participation in decision-making" } },
  { slug: "sante-communautaire", icon: "home", title: { fr: "Santé communautaire", en: "Community health" } },
  { slug: "sraj", icon: "book", title: { fr: "Santé de la reproduction des ados et jeunes", en: "Adolescent and youth reproductive health" } },
  { slug: "protection-des-enfants", icon: "umbrella", title: { fr: "Protection des enfants", en: "Child protection" } },
  { slug: "citoyennete-civisme", icon: "flag", title: { fr: "Citoyenneté et civisme", en: "Citizenship and civic spirit" } },
  { slug: "sante-mentale", icon: "mind", title: { fr: "Santé mentale", en: "Mental health" } },
];

export const projects = [
  {
    slug: "dambe-funds-sahel",
    title: { fr: "Dambé Funds Sahel", en: "Dambé Funds Sahel" },
    donor: "Dambé Funds Sahel",
    zone: "Sédhiou, Kolda",
    status: "en-cours",
    regions: ["sedhiou", "kolda"],
    summary: {
      fr: "Activités communautaires pour l'abandon des MGF et des mariages d'enfants dans le Sud du pays.",
      en: "Community activities to end FGM and child marriage in the south of the country.",
    },
    tone: "green",
  },
  {
    slug: "amplifychange",
    title: { fr: "Projet AmplifyChange", en: "AmplifyChange project" },
    donor: "AmplifyChange",
    zone: null,
    status: "en-cours",
    summary: {
      fr: "Renforcement de l'action des jeunes pour les droits et la santé sexuelle et reproductive.",
      en: "Strengthening youth action for sexual and reproductive health and rights.",
    },
    tone: "red",
  },
  {
    slug: "voix-essentielles",
    title: { fr: "Voix Essentielles", en: "Essential Voices" },
    donor: "Voix Essentielles",
    zone: null,
    status: "en-cours",
    summary: {
      fr: "Porter la voix des jeunes et des communautés dans le plaidoyer pour les droits des filles.",
      en: "Bringing the voices of young people and communities into advocacy for girls' rights.",
    },
    tone: "yellow",
  },
];

export const regions = [
  "dakar", "diourbel", "fatick", "kaffrine", "kaolack", "kedougou", "kolda",
  "louga", "matam", "saint-louis", "sedhiou", "tambacounda", "thies", "ziguinchor",
].map((slug) => ({
  slug,
  focalPoint: null,
  projectsCount: slug === "sedhiou" || slug === "kolda" ? 1 : 0,
}));

export const partners = [
  "Ambassade des Pays-Bas", "AmplifyChange", "UNFPA", "CRDI", "The Girl Generation",
  "Equipop", "Speak Up Africa", "CECI Sénégal", "ENDA", "CEFOREP", "Urgent Fund Africa", "Ambassade de France",
].map((name) => ({ name, logo: null, url: null }));

export const socialPosts = [
  { id: "s1", network: "facebook", date: "2026-11-10", text: { fr: "Retour en images sur la causerie communautaire organisée avec les jeunes de la cellule régionale.", en: "Photos from the community talk held with young people from the regional unit." }, tone: "green" },
  { id: "s2", network: "instagram", date: "2026-11-08", text: { fr: "Nos jeunes leaders prêts pour les 16 jours d'activisme contre les violences basées sur le genre.", en: "Our young leaders ready for the 16 days of activism against gender-based violence." }, tone: "red" },
  { id: "s3", network: "linkedin", date: "2026-11-05", text: { fr: "Le Réseau a pris part à un atelier national de plaidoyer sur les droits des filles.", en: "The Network took part in a national advocacy workshop on girls' rights." }, tone: "yellow" },
  { id: "s4", network: "facebook", date: "2026-11-02", text: { fr: "Réunion de coordination avec les points focaux des 14 régions.", en: "Coordination meeting with focal points from the 14 regions." }, tone: "yellow" },
  { id: "s5", network: "instagram", date: "2026-10-28", text: { fr: "Une génération libre et épanouie : c'est notre engagement.", en: "A free and fulfilled generation: that is our commitment." }, tone: "green" },
  { id: "s6", network: "linkedin", date: "2026-10-20", text: { fr: "Nous recrutons des bénévoles pour nos prochaines campagnes. Rejoignez-nous !", en: "We are recruiting volunteers for our next campaigns. Join us!" }, tone: "red" },
];
