import { useTranslation } from "react-i18next";
import { getAmountWithSign } from "helper-functions/CardHelpers";

// Shared order summary for the Cart and Checkout pages.
// `totals` may carry any subset of: subtotal, discount, couponDiscount, tax,
// deliveryFee, additionalCharge, total. Only the present ones are shown.
const CartSummary = ({ totals = {}, coupon = null, showTotal = true }) => {
  const { t } = useTranslation();
  const lines = [];
  lines.push({ key: "subtotal", label: t("Subtotal"), value: totals.subtotal });
  if (Number(totals.discount) > 0) {
    lines.push({
      key: "discount",
      label: t("Product discount"),
      value: -Number(totals.discount),
      tone: "is-ok",
    });
  }
  if (totals.couponDiscount !== undefined && (Number(totals.couponDiscount) > 0 || totals.freeDelivery)) {
    lines.push({
      key: "coupon",
      label: coupon?.code ? `${t("Coupon")} (${coupon.code})` : t("Coupon discount"),
      value: totals.freeDelivery ? t("Free delivery") : -Number(totals.couponDiscount),
      tone: "is-ok",
      text: totals.freeDelivery,
    });
  }
  if (Number(totals.tax) > 0) {
    lines.push({ key: "tax", label: t("Tax / VAT"), value: totals.tax });
  }
  if (totals.deliveryFee !== undefined) {
    lines.push({
      key: "delivery",
      label: t("Delivery fee"),
      value: totals.deliveryFee,
    });
  }
  if (Number(totals.additionalCharge) > 0) {
    lines.push({
      key: "additional",
      label: t("Additional charge"),
      value: totals.additionalCharge,
    });
  }

  const formatValue = (line) => {
    if (line.text) return line.value;
    const amount = Number(line.value) || 0;
    if (line.tone === "is-ok" && amount < 0) return `− ${getAmountWithSign(Math.abs(amount))}`;
    return getAmountWithSign(amount);
  };

  return (
    <dl className="as-cart-summary" aria-live="polite">
      {lines.map((line) => (
        <div key={line.key} className={`as-cart-summary-row${line.tone ? ` ${line.tone}` : ""}`}>
          <dt>{line.label}</dt>
          <dd>{formatValue(line)}</dd>
        </div>
      ))}
      {showTotal && (
        <div className="as-cart-summary-row is-total">
          <dt>{t("Total")}</dt>
          <dd>{getAmountWithSign(totals.total || 0)}</dd>
        </div>
      )}
    </dl>
  );
};

export default CartSummary;
