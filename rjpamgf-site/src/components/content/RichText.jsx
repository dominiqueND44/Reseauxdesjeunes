/*
 * Texte brut de l'API : paragraphes séparés par une ligne vide, retours à la ligne simples conservés.
 * Deux conventions simples, utilisables depuis le back-office :
 *   « ## Titre » seul sur sa ligne → intertitre ;
 *   bloc dont chaque ligne commence par « - » → liste à puces.
 */
const HEADING = /^##\s+/;
const BULLET = /^-\s+/;

function Lines({ text }) {
  return text.split("\n").map((line, j) => (
    <span key={j}>
      {j > 0 && <br />}
      {line}
    </span>
  ));
}

export default function RichText({ text, className = "prose" }) {
  if (!text) return null;
  const blocks = String(text)
    .replace(/\r\n?/g, "\n")
    .split(/\n\s*\n/)
    .map((p) => p.trim())
    .filter(Boolean);

  return (
    <div className={className}>
      {blocks.map((block, i) => {
        const lines = block.split("\n").map((l) => l.trim());

        if (lines.length === 1 && HEADING.test(lines[0])) {
          return <h2 key={i}>{lines[0].replace(HEADING, "")}</h2>;
        }
        // Intertitre suivi directement du texte, sans ligne vide
        if (HEADING.test(lines[0])) {
          return [
            <h2 key={`${i}h`}>{lines[0].replace(HEADING, "")}</h2>,
            <RichBlock key={i} lines={lines.slice(1)} />,
          ];
        }
        return <RichBlock key={i} lines={lines} />;
      })}
    </div>
  );
}

function RichBlock({ lines }) {
  if (lines.length > 0 && lines.every((l) => BULLET.test(l))) {
    return (
      <ul>
        {lines.map((l, j) => (
          <li key={j}>{l.replace(BULLET, "")}</li>
        ))}
      </ul>
    );
  }
  return (
    <p>
      <Lines text={lines.join("\n")} />
    </p>
  );
}
