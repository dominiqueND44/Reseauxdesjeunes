import VideoPlayer from "../components/content/VideoPlayer.jsx";

/* Bloc « Vidéo » : lecteur YouTube (sans cookie) ou Vimeo, chargé seulement au clic */
export default function VideoBlock({ data }) {
  if (!data.embedUrl) return null;
  return (
    <section className="section">
      <div className="container detail__narrow">
        {data.title && <h2 className="video-block__title">{data.title}</h2>}
        <VideoPlayer embedUrl={data.embedUrl} title={data.title} />
        {data.caption && <p className="video-block__caption">{data.caption}</p>}
      </div>
    </section>
  );
}
