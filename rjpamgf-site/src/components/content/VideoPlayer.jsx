import { useState } from "react";
import { useTranslation } from "react-i18next";
import Icon from "../ui/Icon.jsx";

/*
 * Lecteur vidéo chargé seulement au clic : rien n'est demandé à YouTube ou Vimeo avant
 * (pas de cookie, page plus légère). Sans miniature (Vimeo), visuel de remplacement vert.
 */
export default function VideoPlayer({ embedUrl, file = null, title, thumbnail = null }) {
  const { t } = useTranslation();
  const [playing, setPlaying] = useState(false);

  // Vidéo téléversée sur le site : lecteur du navigateur (seules les métadonnées sont préchargées)
  if (file) {
    return (
      <div className="video-player">
        <video
          src={thumbnail ? file : `${file}#t=0.1`}
          poster={thumbnail || undefined}
          controls
          preload="metadata"
          playsInline
          aria-label={title || t("videos.player")}
        />
      </div>
    );
  }
  if (!embedUrl) return null;

  const src = `${embedUrl}${embedUrl.includes("?") ? "&" : "?"}autoplay=1`;
  return (
    <div className="video-player">
      {playing ? (
        <iframe
          src={src}
          title={title || t("videos.player")}
          allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
          allowFullScreen
          loading="lazy"
        />
      ) : (
        <button type="button" className="video-player__poster" onClick={() => setPlaying(true)}>
          {thumbnail ? <img src={thumbnail} alt="" loading="lazy" /> : <span className="cover cover--placeholder cover--green" aria-hidden="true"></span>}
          <span className="video-player__play" aria-hidden="true">
            <Icon name="play" size={30} />
          </span>
          <span className="sr-only">
            {t("videos.play")}
            {title ? ` : ${title}` : ""}
          </span>
        </button>
      )}
    </div>
  );
}
