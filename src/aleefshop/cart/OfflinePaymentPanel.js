import { useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { submitOfflinePayment } from "../adapters/checkoutAdapter";

// Shown after an offline-payment order is placed: the customer picks the
// method they paid through and fills the payment information.
const OfflinePaymentPanel = ({ methods, order, guestId, onSubmitted }) => {
  const { t } = useTranslation();
  const [methodId, setMethodId] = useState(methods[0]?.id ?? null);
  const [values, setValues] = useState({});
  const [note, setNote] = useState("");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);

  const method = useMemo(
    () => methods.find((item) => Number(item.id) === Number(methodId)) || null,
    [methods, methodId]
  );
  const informations = method?.method_informations || [];

  const setField = (key) => (e) =>
    setValues((prev) => ({ ...prev, [key]: e.target.value }));

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError("");
    if (!method) {
      setError(t("Choose a payment method."));
      return;
    }
    const missing = informations.find(
      (info) => Number(info.is_required) === 1 && !String(values[info.customer_input] || "").trim()
    );
    if (missing) {
      setError(t("Please fill in all required fields."));
      return;
    }
    const data = {
      payment_method: method.method_name,
      method_id: method.id,
      order_id: order.order_id,
      customer_note: note.trim(),
    };
    if (guestId) data.guest_id = guestId;
    informations.forEach((info) => {
      data[info.customer_input] = String(values[info.customer_input] || "").trim();
    });
    setBusy(true);
    const result = await submitOfflinePayment(data);
    setBusy(false);
    if (!result.ok) {
      setError(result.error || t("Could not submit payment information."));
      return;
    }
    onSubmitted();
  };

  return (
    <form className="as-form as-panel as-offline-panel" onSubmit={handleSubmit} noValidate>
      <h3 className="as-checkout-title">{t("Payment information")}</h3>
      <p className="as-muted">
        {t("You chose offline payment. Tell us how you paid for order")} #
        {order.order_id}, {t("then send the payment details below.")}
      </p>
      <label className="as-offline-method">
        <span>{t("Payment method")} *</span>
        <select
          value={methodId ?? ""}
          onChange={(e) => {
            setMethodId(e.target.value);
            setValues({});
          }}
          disabled={busy}
        >
          {methods.map((item) => (
            <option key={item.id} value={item.id}>
              {item.method_name}
            </option>
          ))}
        </select>
      </label>
      {informations.map((info) => (
        <label key={info.customer_input}>
          <span>
            {info.placeholder || info.customer_input}
            {Number(info.is_required) === 1 ? " *" : ""}
          </span>
          <input
            type="text"
            value={values[info.customer_input] || ""}
            onChange={setField(info.customer_input)}
            disabled={busy}
          />
        </label>
      ))}
      <label>
        <span>{t("Note")}</span>
        <textarea
          rows={2}
          value={note}
          onChange={(e) => setNote(e.target.value)}
          disabled={busy}
        />
      </label>
      <div className="as-form-actions">
        <button type="submit" className="as-btn as-btn-primary" disabled={busy}>
          {busy ? t("Submitting...") : t("Submit payment info")}
        </button>
      </div>
      {error && (
        <p className="as-form-error" role="alert">
          {error}
        </p>
      )}
    </form>
  );
};

export default OfflinePaymentPanel;
