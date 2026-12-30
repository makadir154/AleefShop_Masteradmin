import { getAmountWithSign } from "helper-functions/CardHelpers";

const num = (value) => {
  const n = Number(value);
  return Number.isFinite(n) ? n : 0;
};

export const formatLedgerDate = (value) => {
  if (!value) return "";
  const date = new Date(String(value).replace(" ", "T"));
  if (Number.isNaN(date.getTime())) return String(value);
  return date.toLocaleDateString(undefined, {
    year: "numeric",
    month: "short",
    day: "numeric",
  });
};

// Wallet and loyalty-point ledgers share one API shape: { transaction_type,
// credit, debit, admin_bonus, balance, status, created_at }.
export const normalizeTransaction = (item, index) => {
  if (!item || typeof item !== "object") return null;
  const debit = num(item.debit);
  const credit = num(item.credit) + num(item.admin_bonus);
  const isDebit = debit > 0;
  return {
    key: `tx-${item.id ?? item.transaction_id ?? index}-${index}`,
    date: formatLedgerDate(item.created_at),
    label: String(item.transaction_type || "transaction").replaceAll("_", " "),
    amount: isDebit ? `- ${getAmountWithSign(debit)}` : `+ ${getAmountWithSign(credit)}`,
    direction: isDebit ? "out" : "in",
    balance:
      item.balance !== undefined && item.balance !== null
        ? getAmountWithSign(item.balance)
        : "",
    status: Number(item.status) === 0 ? "hold" : "",
  };
};

export const normalizeOrder = (order, index) => {
  if (!order || typeof order !== "object") return null;
  const id = order.id ?? order.order_id ?? index;
  return {
    key: `order-${id}`,
    date: formatLedgerDate(order.created_at),
    label: `${String(order.order_status || "order").replaceAll("_", " ")} · #${id}`,
    amount: getAmountWithSign(order.order_amount ?? order.total_amount ?? 0),
    direction: "neutral",
    balance: "",
    status: "",
    href: `/profile?page=my-orders&orderId=${id}`,
  };
};

export const normalizeCoupon = (coupon, index) => {
  if (!coupon || typeof coupon !== "object") return null;
  return {
    key: `coupon-${coupon.id ?? coupon.code ?? index}`,
    date: coupon.end_date || coupon.expire_date
      ? formatLedgerDate(coupon.end_date || coupon.expire_date)
      : "",
    label: coupon.code || coupon.title || "coupon",
    amount:
      coupon.coupon_type === "free_delivery"
        ? "Free delivery"
        : coupon.discount_type === "percent"
        ? `${num(coupon.discount)}%`
        : getAmountWithSign(coupon.discount ?? 0),
    direction: "neutral",
    balance:
      num(coupon.min_purchase) > 0
        ? getAmountWithSign(coupon.min_purchase)
        : "",
    status: "",
  };
};

// Maps an unknown response shape onto an array, so a backend change cannot crash the tab.
export const rowsFromResponse = (response, field, normalize) => {
  const list = Array.isArray(response)
    ? response
    : Array.isArray(response?.[field])
    ? response[field]
    : Array.isArray(response?.data)
    ? response.data
    : [];
  return list.map(normalize).filter(Boolean);
};
