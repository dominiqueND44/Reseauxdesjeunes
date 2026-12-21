import { Navigate, Route, Routes, useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import Layout from "./components/layout/Layout.jsx";
import Home from "./pages/Home.jsx";
import ContentPage from "./pages/ContentPage.jsx";
import SearchPage from "./pages/SearchPage.jsx";
import NewsList from "./pages/news/NewsList.jsx";
import NewsDetail from "./pages/news/NewsDetail.jsx";
import SocialPosts from "./pages/news/SocialPosts.jsx";
import { FEATURES } from "./config/features.js";
import AgendaPage from "./pages/news/AgendaPage.jsx";
import EventDetail from "./pages/news/EventDetail.jsx";
import DomainsPage from "./pages/actions/DomainsPage.jsx";
import DomainDetail from "./pages/actions/DomainDetail.jsx";
import ProjectsList from "./pages/actions/ProjectsList.jsx";
import ProjectDetail from "./pages/actions/ProjectDetail.jsx";
import PresencePage from "./pages/network/PresencePage.jsx";
import RegionDetail from "./pages/network/RegionDetail.jsx";
import PartnersPage from "./pages/network/PartnersPage.jsx";
import OrgChartPage from "./pages/network/OrgChartPage.jsx";
import PoliciesPage from "./pages/network/PoliciesPage.jsx";
import PolicyDetail from "./pages/network/PolicyDetail.jsx";
import AssociationsPage from "./pages/network/AssociationsPage.jsx";
import DocumentsPage from "./pages/resources/DocumentsPage.jsx";
import PhotosPage from "./pages/resources/PhotosPage.jsx";
import AlbumDetail from "./pages/resources/AlbumDetail.jsx";
import VideosPage from "./pages/resources/VideosPage.jsx";
import PressPage from "./pages/resources/PressPage.jsx";
import EngagePage from "./pages/engage/EngagePage.jsx";
import { useHref } from "./hooks/useLang.js";
import ContactPage from "./pages/ContactPage.jsx";
import HelpPage from "./pages/HelpPage.jsx";

/* Anciennes adresses /fr/... : même page, sans le préfixe (le français est la langue par défaut) */
function LegacyFrRedirect() {
  const { pathname, search, hash } = useLocation();
  const to = (pathname.replace(/^\/fr(?=\/|$)/, "") || "/") + search + hash;
  return <Navigate to={to} replace />;
}

/* Anciennes pages de « S'engager » (membre-bénévole, recrutement, idée de projet) : page unique */
function EngageRedirect() {
  const href = useHref();
  return <Navigate to={href("s-engager")} replace />;
}

/*
 * Toutes les pages lisent leur bandeau et leurs blocs dans l'API (GET /pages/{slug}).
 * Une adresse inconnue est cherchée parmi les pages créées dans l'administration (GET /pages?path=),
 * sinon page 404.
 * Adresses : français sans préfixe (/actualites), anglais avec /en (/en/actualites).
 */
export default function App() {
  const { t } = useTranslation();
  const network = [{ label: t("nav.network") }];

  // Même liste de pages pour les deux langues
  const pages = (
    <>
        <Route index element={<Home />} />

        <Route path="actualites" element={<NewsList />} />
        <Route path="actualites/communiques" element={<NewsList key="communiques" fixedCategory="communiques" />} />
        {/* Flux des réseaux sociaux désactivé (src/config/features.js) : l'adresse renvoie vers Actualités */}
        <Route path="actualites/reseaux-sociaux" element={FEATURES.socialFeed ? <SocialPosts /> : <Navigate to=".." relative="path" replace />} />
        <Route path="actualites/agenda" element={<AgendaPage />} />
        <Route path="actualites/agenda/:slug" element={<EventDetail />} />
        <Route path="actualites/:slug" element={<NewsDetail />} />

        <Route path="nos-actions/domaines" element={<DomainsPage />} />
        <Route path="nos-actions/domaines/:slug" element={<DomainDetail />} />
        <Route path="nos-actions/projets-en-cours" element={<ProjectsList key="en-cours" status="en-cours" />} />
        <Route path="nos-actions/projets-realises" element={<ProjectsList key="realise" status="realise" />} />
        <Route path="nos-actions/projets/:slug" element={<ProjectDetail />} />

        <Route path="le-reseau/qui-sommes-nous" element={<ContentPage slug="qui-sommes-nous" crumbs={network} />} />
        <Route path="le-reseau/mot-de-la-presidente" element={<ContentPage slug="mot-de-la-presidente" crumbs={network} />} />
        <Route path="le-reseau/organigramme" element={<OrgChartPage />} />
        <Route path="le-reseau/presence-nationale" element={<PresencePage />} />
        <Route path="le-reseau/presence-nationale/:region" element={<RegionDetail />} />
        <Route path="le-reseau/associations-membres" element={<AssociationsPage />} />
        <Route path="le-reseau/nos-approches" element={<ContentPage slug="nos-approches" crumbs={network} />} />
        <Route path="le-reseau/nos-politiques" element={<PoliciesPage />} />
        <Route path="le-reseau/nos-politiques/:slug" element={<PolicyDetail />} />
        <Route path="le-reseau/partenaires" element={<PartnersPage />} />

        <Route path="ressources/documents" element={<DocumentsPage />} />
        <Route path="ressources/photos" element={<PhotosPage />} />
        <Route path="ressources/photos/:slug" element={<AlbumDetail />} />
        <Route path="ressources/videos" element={<VideosPage />} />
        <Route path="ressources/presse" element={<PressPage />} />

        {/* Rubrique « S'engager » : une seule page d'inscription ; les anciennes adresses y renvoient */}
        <Route path="s-engager" element={<EngagePage />} />
        <Route path="s-engager/*" element={<EngageRedirect />} />

        <Route path="contact" element={<ContactPage />} />
        <Route path="besoin-d-aide" element={<HelpPage />} />
        <Route path="recherche" element={<SearchPage />} />

        <Route path="mentions-legales" element={<ContentPage slug="mentions-legales" />} />
        <Route path="confidentialite" element={<ContentPage slug="confidentialite" />} />
        <Route path="cookies" element={<ContentPage slug="cookies" />} />
        <Route path="conditions-utilisation" element={<ContentPage slug="conditions-utilisation" />} />

        {/* Pages créées dans l'administration ; sinon 404 */}
        <Route path="*" element={<ContentPage />} />
    </>
  );

  return (
    <Routes>
      <Route path="/fr/*" element={<LegacyFrRedirect />} />
      <Route path="/en" element={<Layout />}>
        {pages}
      </Route>
      <Route path="/" element={<Layout />}>
        {pages}
      </Route>
    </Routes>
  );
}
