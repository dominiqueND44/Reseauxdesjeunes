/*
 * Données de démonstration « Le Réseau » : qui sommes-nous, politiques, points focaux, organigramme.
 * Même format que l'API Laravel. Les textes reprennent les informations déjà connues du Réseau ;
 * ils seront remplacés par les textes validés de la cellule communication depuis le back-office.
 * Les personnes sans nom connu sont marquées « À renseigner ».
 */

export const whoWeArePage = {
  slug: "qui-sommes-nous",
  seo: {
    title: { fr: "Qui sommes-nous", en: "Who we are" },
    description: {
      fr: "Un réseau de jeunes engagés dans les 14 régions du Sénégal pour l'abandon des mutilations génitales féminines et des mariages d'enfants.",
      en: "A network of young people in Senegal's 14 regions working to end female genital mutilation and child marriage.",
    },
  },
  blocks: [
    {
      id: "q1",
      type: "text_image",
      data: {
        eyebrow: { fr: "Le Réseau", en: "The Network" },
        title: { fr: "Des jeunes au cœur du changement", en: "Young people at the heart of change" },
        text: {
          fr: "Le Réseau des Jeunes pour la Promotion de l'Abandon des MGF et des Mariages d'Enfants (RJPAMGF/ME) rassemble des jeunes femmes et des jeunes hommes engagés pour les droits des filles et des femmes.\n\nCréé en mai 2015 à Dakar et enregistré en 2016, le Réseau agit aujourd'hui dans les 14 régions du Sénégal, aux côtés des familles, des leaders religieux et coutumiers, et des autorités locales.",
          en: "The Youth Network for the Promotion of the Abandonment of FGM and Child Marriage (RJPAMGF/ME) brings together young women and men committed to the rights of girls and women.\n\nFounded in May 2015 in Dakar and registered in 2016, the Network now works in all 14 regions of Senegal, alongside families, religious and traditional leaders, and local authorities.",
        },
        image: null,
        imageAlt: { fr: "", en: "" },
        reverse: false,
      },
    },
    {
      id: "q2",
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
    {
      id: "q3",
      type: "text_image",
      data: {
        eyebrow: { fr: "Notre mission", en: "Our mission" },
        title: { fr: "Un Sénégal sans MGF ni mariage d'enfants d'ici 2030", en: "A Senegal free of FGM and child marriage by 2030" },
        text: {
          fr: "Le Réseau contribue à l'élimination des mutilations génitales féminines et des mariages d'enfants en mobilisant les jeunes comme acteurs du changement social.\n\nIl informe, sensibilise et dialogue avec les communautés, forme ses membres au plaidoyer et accompagne les filles et les familles vers les services de protection.",
          en: "The Network works to end female genital mutilation and child marriage by mobilising young people as agents of social change.\n\nIt informs, raises awareness and holds dialogues with communities, trains its members in advocacy, and directs girls and families to protection services.",
        },
        image: null,
        imageAlt: { fr: "", en: "" },
        reverse: true,
      },
    },
    {
      id: "q4",
      type: "timeline",
      data: {
        eyebrow: { fr: "Notre histoire", en: "Our story" },
        title: { fr: "Les grandes étapes", en: "Key milestones" },
        items: [
          { year: "2015", title: { fr: "Création à Dakar", en: "Founded in Dakar" }, text: { fr: "Des jeunes se réunissent en mai 2015 pour porter ensemble la lutte contre les MGF et les mariages d'enfants.", en: "Young people come together in May 2015 to lead the fight against FGM and child marriage." } },
          { year: "2016", title: { fr: "Reconnaissance officielle", en: "Official registration" }, text: { fr: "Le Réseau est enregistré et structure ses premières cellules régionales.", en: "The Network is registered and sets up its first regional units." } },
          { year: { fr: "Aujourd'hui", en: "Today" }, title: { fr: "Présent dans les 14 régions", en: "Present in all 14 regions" }, text: { fr: "Chaque région est animée par une cellule et un point focal, en lien avec les Inspections régionales de la Jeunesse.", en: "Each region is led by a unit and a focal point, working with the regional Youth Inspectorates." } },
          { year: "2030", title: { fr: "Notre objectif", en: "Our goal" }, text: { fr: "Zéro MGF, zéro mariage d'enfants.", en: "Zero FGM, zero child marriage." } },
        ],
      },
    },
    {
      id: "q5",
      type: "gallery",
      data: {
        eyebrow: { fr: "En images", en: "In pictures" },
        title: { fr: "Le Réseau sur le terrain", en: "The Network in the field" },
        items: [
          { image: null, caption: { fr: "Causerie communautaire", en: "Community talk" } },
          { image: null, caption: { fr: "Formation des points focaux", en: "Focal point training" } },
          { image: null, caption: { fr: "Marche de sensibilisation", en: "Awareness walk" } },
          { image: null, caption: { fr: "Dialogue avec les leaders", en: "Dialogue with leaders" } },
          { image: null, caption: { fr: "Émission radio", en: "Radio show" } },
          { image: null, caption: { fr: "Réunion de coordination", en: "Coordination meeting" } },
        ],
      },
    },
  ],
};

export const policies = [
  {
    slug: "protection-de-l-enfance",
    icon: "shield",
    title: { fr: "Politique de protection de l'enfance", en: "Child protection policy" },
    summary: {
      fr: "Les engagements du Réseau pour protéger les enfants et les jeunes avec qui il travaille.",
      en: "The Network's commitments to protect the children and young people it works with.",
    },
    body: {
      fr: "Texte de démonstration. La politique validée sera publiée depuis l'espace d'administration.\n\nElle précise les règles de conduite des membres, la manière de signaler une situation préoccupante et les mesures prises en cas de manquement.",
      en: "Demonstration text. The approved policy will be published from the admin area.\n\nIt sets out the members' code of conduct, how to report a concern and the measures taken in case of a breach.",
    },
    file: null,
    updatedAt: "2026-01-15",
  },
  {
    slug: "ne-pas-nuire",
    icon: "hand",
    title: { fr: "Principe « Ne pas nuire »", en: "« Do no harm » principle" },
    summary: {
      fr: "Agir sans exposer les filles, les familles ni les communautés à de nouveaux risques.",
      en: "Acting without exposing girls, families or communities to new risks.",
    },
    body: null,
    file: null,
    updatedAt: "2026-01-15",
  },
  {
    slug: "genre-et-inclusion",
    icon: "balance",
    title: { fr: "Politique genre et inclusion", en: "Gender and inclusion policy" },
    summary: {
      fr: "L'égalité entre les femmes et les hommes dans la vie et les instances du Réseau.",
      en: "Equality between women and men in the life and bodies of the Network.",
    },
    body: null,
    file: null,
    updatedAt: null,
  },
];

/* Points focaux : complètent les régions (src/mocks/data.js) */
export const focalPoints = [];

/* Organigramme : niveaux dans l'ordre des rangs, « parent » = slug du niveau supérieur ; lead = responsable du niveau */
export const team = [
  {
    slug: "presidence",
    parent: null,
    title: { fr: "Présidence", en: "Presidency" },
    description: null,
    members: [
      {
        id: "m1",
        name: "Ndeye Farma NDAO",
        role: { fr: "Présidente du Réseau", en: "President of the Network" },
        photo: null,
        bio: {
          fr: "Présidente du Réseau des Jeunes pour la Promotion de l'Abandon des MGF et des Mariages d'Enfants.",
          en: "President of the Youth Network for the Promotion of the Abandonment of FGM and Child Marriage.",
        },
        email: null,
        linkedin: null,
        region: null,
        lead: true,
      },
    ],
  },
  {
    slug: "bureau-executif",
    parent: "presidence",
    title: { fr: "Bureau exécutif", en: "Executive board" },
    description: {
      fr: "Le bureau met en œuvre les orientations du Réseau et coordonne l'action des cellules régionales.",
      en: "The board implements the Network's strategy and coordinates the regional units.",
    },
    members: [
      { id: "m2", name: "À renseigner", role: { fr: "Vice-présidente", en: "Vice-president" }, photo: null, bio: null, email: null, linkedin: null, region: null },
      { id: "m3", name: "À renseigner", role: { fr: "Secrétaire général(e)", en: "Secretary general" }, photo: null, bio: null, email: null, linkedin: null, region: null },
      { id: "m4", name: "À renseigner", role: { fr: "Trésorier(ère)", en: "Treasurer" }, photo: null, bio: null, email: null, linkedin: null, region: null },
    ],
  },
  {
    slug: "commissions",
    parent: "bureau-executif",
    title: { fr: "Commissions", en: "Committees" },
    description: null,
    members: [
      { id: "m5", name: "À renseigner", role: { fr: "Chargé(e) de communication", en: "Communications officer" }, photo: null, bio: null, email: null, linkedin: null, region: null },
      { id: "m6", name: "À renseigner", role: { fr: "Chargé(e) des programmes", en: "Programmes officer" }, photo: null, bio: null, email: null, linkedin: null, region: null },
    ],
  },
];
