import RichText from "../components/content/RichText.jsx";
import SmartLink from "../components/content/SmartLink.jsx";
import Icon from "../components/ui/Icon.jsx";

const BUTTON = { green: "btn--yellow", yellow: "btn--dark", red: "btn--yellow" };

/* Bloc « Appel à l'action » : bandeau de couleur avec un bouton (adresse du site ou lien complet) */
export default function Cta({ data }) {
  const style = ["green", "yellow", "red"].includes(data.style) ? data.style : "green";
  const button = data.button;
  return (
    <section className="section">
      <div className="container">
        <div className={`cta-block cta-block--${style}`}>
          <div>
            <h2>{data.title}</h2>
            {data.text && <RichText text={data.text} className="cta-block__text" />}
          </div>
          {button?.label && button?.path && (
            <SmartLink path={button.path} className={`btn ${BUTTON[style]}`}>
              {button.label}
              <Icon name="arrow" size={18} />
            </SmartLink>
          )}
        </div>
      </div>
    </section>
  );
}
