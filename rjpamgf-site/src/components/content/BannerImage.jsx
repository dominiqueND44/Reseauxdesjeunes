/* Photo de fond d'un bandeau vert, en transparence (décorative, ignorée par les lecteurs d'écran) */
export default function BannerImage({ image, opacity }) {
  if (!image) return null;
  return (
    <div className="page-hero__bg" aria-hidden="true" style={{ "--banner-opacity": opacity }}>
      <img src={image} alt="" decoding="async" />
    </div>
  );
}
