import { useRouter } from "next/router";
import { getModuleId } from "helper-functions/getModuleId";
import { useTranslation } from "react-i18next";
import { HOOK_EVENTS, runHook } from "./hooks";
import {
  getAmountWithSign,
  getDiscountedAmount,
} from "helper-functions/CardHelpers";

const StarIcon = () => (
  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
    <path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z" />
  </svg>
);

const getDiscountText = (item, t) => {
  const storeDiscount = Number.parseInt(item?.store_discount, 10);
  if (storeDiscount > 0) return `${storeDiscount}% ${t("off")}`;
  const discount = Number.parseInt(item?.discount, 10);
  if (discount > 0) {
    if (item?.discount_type === "percent") return `${discount}% ${t("off")}`;
    return getAmountWithSign(discount, discount % 1 !== 0);
  }
  return null;
};

const AleefProductCard = ({ item }) => {
  const { t } = useTranslation();
  const router = useRouter();
  if (!item) return null;

  const finalPrice = getDiscountedAmount(
    item.price,
    item.discount,
    item.discount_type,
    item.store_discount,
    item.quantity
  );
  const hasDiscount = Number(finalPrice) !== Number(item.price);
  const discountText = getDiscountText(item, t);
  const rating = Number(item.avg_rating);

  // Opens the product itself with its own module id, so items from any
  // module land on the product page (not the currently selected module).
  const openProduct = () => {
    const request = runHook(HOOK_EVENTS.productBeforeOpen, {
      item,
      pathname: "/product/[id]",
      query: {
        id: `${item.slug ? item.slug : item.id}`,
        module_id: `${item.module_id || getModuleId()}`,
      },
    });
    if (!request.cancel) {
      router.push({ pathname: request.pathname, query: request.query });
    }
  };

  return (
    <button
      type="button"
      className="as-card-btn as-product-card"
      onClick={openProduct}
      aria-label={item.name}
    >
      <span className="as-product-media">
        {item.image_full_url ? (
          <img src={item.image_full_url} alt="" loading="lazy" />
        ) : null}
        {discountText ? <span className="as-tag">{discountText}</span> : null}
      </span>
      <span className="as-product-body">
        <span className="as-product-name">{item.name}</span>
        {item.store_name ? (
          <span className="as-store-name">{item.store_name}</span>
        ) : null}
        {rating > 0 ? (
          <span className="as-rating">
            <StarIcon />
            {rating.toFixed(1)}
            {Number(item.rating_count) > 0 ? (
              <span> ({item.rating_count})</span>
            ) : null}
          </span>
        ) : null}
        <span className="as-price-row">
          <span className="as-price">{getAmountWithSign(finalPrice)}</span>
          {hasDiscount ? (
            <span className="as-old">{getAmountWithSign(item.price)}</span>
          ) : null}
        </span>
      </span>
    </button>
  );
};

export default AleefProductCard;
