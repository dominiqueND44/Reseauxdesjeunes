import { useCallback, useEffect, useRef, useState } from "react";
import { Link, useParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useApi } from "../../hooks/useApi.js";
import { useHref, useLang } from "../../hooks/useLang.js";
import { useSeo } from "../../hooks/useSeo.js";
import { formatDate } from "../../utils/format.js";
import PageHero from "../../components/content/PageHero.jsx";
import RichText from "../../components/content/RichText.jsx";
import { SkeletonGrid } from "../../components/content/Skeleton.jsx";
import { EmptyState, ErrorState } from "../../components/content/StatusMessage.jsx";
import Cover from "../../components/cards/Cover.jsx";
import Icon from "../../components/ui/Icon.jsx";
import NotFound from "../NotFound.jsx";

/* Visionneuse : fenêtre modale, flèches gauche / droite, Échap pour fermer, focus rendu à la vignette */
function Lightbox({ photos, index, onChange, onClose }) {
  const { t } = useTranslation();
  const ref = useRef(null);
  const photo = photos[index];

  useEffect(() => {
    const dialog = ref.current;
    if (dialog && !dialog.open) dialog.showModal();
  }, []);

  useEffect(() => {
    const onKey = (e) => {
      if (e.key === "ArrowRight") onChange((index + 1) % photos.length);
      if (e.key === "ArrowLeft") onChange((index - 1 + photos.length) % photos.length);
    };
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [index, photos.length, onChange]);

  return (
    <dialog ref={ref} className="lightbox" aria-label={photo.caption || t("photos.viewer")} onClose={onClose} onClick={(e) => e.target === ref.current && ref.current.close()}>
      <figure className="lightbox__figure">
        {photo.image ? <img src={photo.image} alt={photo.caption || ""} /> : <Cover image={null} />}
        <figcaption>
          {photo.caption && <span>{photo.caption}</span>}
          <span className="lightbox__count">
            {index + 1} / {photos.length}
          </span>
        </figcaption>
      </figure>
      {photos.length > 1 && (
        <>
          <button type="button" className="icon-btn lightbox__nav lightbox__nav--prev" onClick={() => onChange((index - 1 + photos.length) % photos.length)} aria-label={t("photos.previous")}>
            <Icon name="arrow" size={22} />
          </button>
          <button type="button" className="icon-btn lightbox__nav lightbox__nav--next" onClick={() => onChange((index + 1) % photos.length)} aria-label={t("photos.next")}>
            <Icon name="arrow" size={22} />
          </button>
        </>
      )}
      <button type="button" className="icon-btn lightbox__close" onClick={() => ref.current?.close()} aria-label={t("close")}>
        <Icon name="close" size={22} />
      </button>
    </dialog>
  );
}

export default function AlbumDetail() {
  const { slug } = useParams();
  const { t } = useTranslation();
  const href = useHref();
  const lang = useLang();
  const { data: album, error, retry } = useApi(`/albums/${slug}`);
  const [open, setOpen] = useState(null);
  const thumbs = useRef([]);
  useSeo(error ? null : { title: album?.title, description: album?.description, image: album?.photos?.[0]?.image });

  const close = useCallback(() => {
    const last = open;
    setOpen(null);
    thumbs.current[last]?.focus();
  }, [open]);

  if (error?.status === 404) return <NotFound />;
  const photos = album?.photos ?? [];

  return (
    <>
      <PageHero
        crumbs={[{ label: t("nav.resources") }, { label: t("photos.title"), to: "ressources/photos" }, { label: album?.title }]}
        eyebrow={t("photos.title")}
        title={error ? t("status.errorTitle") : album?.title}
      >
        {album && (
          <ul className="page-hero__meta">
            {album.date && (
              <li>
                <Icon name="calendar" size={16} />
                <time dateTime={album.date}>{formatDate(album.date, lang)}</time>
              </li>
            )}
            <li>
              <Icon name="image" size={16} />
              {t("photos.count", { count: photos.length })}
            </li>
          </ul>
        )}
      </PageHero>

      <section className="section">
        <div className="container">
          {error ? (
            <ErrorState error={error} onRetry={retry} />
          ) : !album ? (
            <SkeletonGrid variant="news" count={6} />
          ) : (
            <>
              {album.description && <RichText text={album.description} className="prose detail__narrow album-intro" />}
              {photos.length === 0 ? (
                <EmptyState text={t("photos.emptyAlbum")} />
              ) : (
                <ul className="gallery album-photos">
                  {photos.map((p, i) => (
                    <li key={i} className="gallery__item">
                      <button type="button" className="album-photo" ref={(el) => (thumbs.current[i] = el)} onClick={() => setOpen(i)}>
                        <figure>
                          <div className="gallery__media">
                            <Cover image={p.image} alt={p.caption || ""} tone={["green", "yellow", "red"][i % 3]} />
                          </div>
                          {p.caption && <figcaption>{p.caption}</figcaption>}
                        </figure>
                        <span className="sr-only">{t("photos.enlarge")}</span>
                      </button>
                    </li>
                  ))}
                </ul>
              )}
              <p>
                <Link to={href("ressources/photos")} className="link-arrow">
                  {t("photos.back")}
                </Link>
              </p>
            </>
          )}
        </div>
      </section>
      {open !== null && photos[open] && <Lightbox photos={photos} index={open} onChange={setOpen} onClose={close} />}
    </>
  );
}
