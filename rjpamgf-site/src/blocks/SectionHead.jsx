export default function SectionHead({ eyebrow, title, text, center = false, action = null }) {
  return (
    <div className={`section-head ${center ? "section-head--center" : ""} ${action ? "section-head--action" : ""}`}>
      <div>
        {eyebrow && <p className="eyebrow">{eyebrow}</p>}
        {title && <h2>{title}</h2>}
        {text && <p>{text}</p>}
      </div>
      {action}
    </div>
  );
}
