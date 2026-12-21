/* Portrait : photo si disponible, sinon initiales sur fond vert */
function initialsOf(name) {
  const words = String(name || "")
    .replace(/[^\p{L}\s'-]/gu, " ")
    .split(/\s+/)
    .filter(Boolean);
  if (!words.length || /^à renseigner$/i.test(String(name).trim())) return "";
  return (words[0][0] + (words.length > 1 ? words[words.length - 1][0] : "")).toUpperCase();
}

export default function Avatar({ name, photo, size = "md" }) {
  return (
    <span className={`avatar avatar--${size}`}>
      {photo ? (
        <img src={photo} alt="" loading="lazy" />
      ) : (
        <span className="avatar__initials" aria-hidden="true">
          {initialsOf(name) || <span className="avatar__silhouette" />}
        </span>
      )}
    </span>
  );
}
