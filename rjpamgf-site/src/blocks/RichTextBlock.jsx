import RichText from "../components/content/RichText.jsx";

/* Bloc « Texte » : surtitre, titre et texte libre (paragraphes séparés par une ligne vide) */
export default function RichTextBlock({ data }) {
  return (
    <section className="section rich-block">
      <div className="container detail__narrow">
        {data.eyebrow && <p className="eyebrow">{data.eyebrow}</p>}
        {data.title && <h2>{data.title}</h2>}
        <RichText text={data.text} />
      </div>
    </section>
  );
}
