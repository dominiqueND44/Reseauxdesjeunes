/* Traduit une erreur d'envoi de formulaire en { message, fields } affichables */
export function describeFormError(err, t) {
  if (err?.status === 422) {
    const fields = Object.fromEntries(Object.entries(err.errors || {}).map(([k, v]) => [k, Array.isArray(v) ? v[0] : String(v)]));
    return { message: t("forms.invalid"), fields };
  }
  if (err?.status === 429) return { message: t("forms.tooMany"), fields: {} };
  if (err?.status === 0) return { message: t("forms.offline"), fields: {} };
  return { message: t("formError"), fields: {} };
}
