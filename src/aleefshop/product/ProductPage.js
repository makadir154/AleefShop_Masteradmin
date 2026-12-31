import { useEffect, useState } from "react";
import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import toast from "react-hot-toast";
import { getModuleId } from "helper-functions/getModuleId";
import { getCurrentModuleType } from "helper-functions/getCurrentModuleType";
import {
  getAmountWithSign,
  getDiscountedAmount,
} from "helper-functions/CardHelpers";
import { HOOK_EVENTS, runHook } from "../hooks";
import { safeMap } from "../engines/contract";
import {
  addProductToCart,
  fetchRelatedStoreItems,
} from "../adapters/productAdapter";
import useShellCart from "../shell/useShellCart";
import ProductCard from "../ProductCard";
import RailSection from "../RailSection";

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

const ProductPage = ({ item, engine, moduleId }) => {
  const { t } = useTranslation();
  const router = useRouter();
  const { cartListRefetch } = useShellCart();
  const [quantity, setQuantity] = useState(1);
  const [adding, setAdding] = useState(false);
  const [activeImage, setActiveImage] = useState("");
  const [related, setRelated] = useState([]);

  const itemId = item?.id;
  const itemModuleId = moduleId || `${item?.module_id || getModuleId() || ""}`;

  useEffect(() => {
    setQuantity(1);
    setActiveImage(item?.image_full_url || "");
  }, [itemId, item?.image_full_url]);

  useEffect(() => {
    let alive = true;
    if (!itemId) return undefined;
    fetchRelatedStoreItems({ itemId, moduleId: itemModuleId, limit: 8 }).then(
      (list) => {
        if (!alive) return;
        const normalized = safeMap(list, engine?.normalizeProduct).filter(
          (entry) => entry.id !== itemId
        );
        setRelated(normalized);
      }
    );
    return () => {
      alive = false;
    };
  }, [itemId, itemModuleId, engine]);

  if (!item) return null;

  const store = item.store_details;
  const stock = Number(item.stock);
  const stockKnown = item.stock !== null && item.stock !== undefined && Number.isFinite(stock);
  const hasStock = !stockKnown || stock > 0;
  const cartLimit = Number(item.maximum_cart_quantity);
  const limits = [99];
  if (cartLimit > 0) limits.push(cartLimit);
  if (stockKnown && stock > 0) limits.push(Math.floor(stock));
  const maxQty = Math.max(1, Math.min(...limits));
  const finalPrice = getDiscountedAmount(
    item.price,
    item.discount,
    item.discount_type,
    item.store_discount,
    quantity
  );
  const hasDiscount = Number(finalPrice) !== Number(item.price);
  const discountText = getDiscountText(item, t);
  const rating = Number(item.avg_rating);
  const images = item.images || [];
  const shownImage = activeImage || images[0] || item.image_full_url || "";

  const changeQuantity = (delta) => {
    setQuantity((current) => {
      const next = current + delta;
      if (next < 1) return 1;
      if (next > maxQty) return maxQty;
      return next;
    });
  };

  const handleAdd = async () => {
    const request = runHook(HOOK_EVENTS.productBeforeAddToCart, {
      item,
      quantity,
      moduleId: itemModuleId,
    });
    if (request.cancel) return;
    setAdding(true);
    const result = await addProductToCart({
      item,
      quantity: request.quantity || quantity,
      moduleId: request.moduleId || itemModuleId,
    });
    setAdding(false);
    if (result.ok) {
      toast.success(t("Item added to cart"));
      cartListRefetch();
    } else {
      toast.error(result.error || t("Could not add the item to the cart"));
    }
  };

  const openStore = () => {
    if (!store) return;
    const request = runHook(HOOK_EVENTS.storeBeforeOpen, {
      store,
      pathname: "/store/[id]",
      query: {
        id: `${store.slug ? store.slug : store.id}`,
        module_id: `${store.module_id || item.module_id || getModuleId()}`,
        module_type:
          store.module_type || item.module_type || getCurrentModuleType(),
        store_zone_id: `${store.zone_id ?? ""}`,
        distance: store.distance,
      },
    });
    if (!request.cancel) {
      router.push({ pathname: request.pathname, query: request.query });
    }
  };

  return (
    <div className="as-product-page">
      <div className="as-product-grid">
        <div className="as-product-gallery">
          <div className="as-product-main">
            {shownImage ? (
              <img src={shownImage} alt={item.name} />
            ) : (
              <span className="as-muted">{t("No image")}</span>
            )}
            {discountText ? <span className="as-tag">{discountText}</span> : null}
          </div>
          {images.length > 1 ? (
            <div className="as-product-thumbs" role="group" aria-label={t("Images")}>
              {images.map((image, index) => (
                <button
                  key={image}
                  type="button"
                  className={`as-thumb${image === shownImage ? " is-active" : ""}`}
                  aria-label={`${t("Image")} ${index + 1}`}
                  aria-pressed={image === shownImage}
                  onClick={() => setActiveImage(image)}
                >
                  <img src={image} alt="" loading="lazy" />
                </button>
              ))}
            </div>
          ) : null}
        </div>

        <div className="as-product-info as-card">
          <div className="as-product-kicker">
            {engine?.label ? (
              <span className="as-pill">{engine.label}</span>
            ) : null}
            {!hasStock ? (
              <span className="as-pill as-pill-danger">{t("Out of stock")}</span>
            ) : null}
          </div>
          <h1 className="as-product-title">{item.name}</h1>

          {rating > 0 ? (
            <span className="as-rating">
              <StarIcon />
              {rating.toFixed(1)}
              {Number(item.rating_count) > 0 ? (
                <span> ({item.rating_count})</span>
              ) : null}
            </span>
          ) : null}

          {store ? (
            <button type="button" className="as-store-link" onClick={openStore}>
              {store.logo_full_url ? (
                <img src={store.logo_full_url} alt="" loading="lazy" />
              ) : null}
              <span>
                <span className="as-store-link-name">{store.name}</span>
                {store.delivery_time ? (
                  <span className="as-store-name">{store.delivery_time}</span>
                ) : null}
              </span>
              <span className="as-store-link-go" aria-hidden="true">
                &#8250;
              </span>
            </button>
          ) : null}

          <div className="as-product-price">
            <span className="as-price as-price-lg">
              {getAmountWithSign(finalPrice)}
            </span>
            {hasDiscount ? (
              <span className="as-old">{getAmountWithSign(item.price)}</span>
            ) : null}
            {discountText ? (
              <span className="as-offer-pill">{discountText}</span>
            ) : null}
          </div>

          {item.description ? (
            <p className="as-product-desc">{item.description}</p>
          ) : null}

          <div className="as-buy-row">
            <div className="as-qty" role="group" aria-label={t("Quantity")}>
              <button
                type="button"
                aria-label={t("Decrease quantity")}
                onClick={() => changeQuantity(-1)}
                disabled={quantity <= 1 || !hasStock}
              >
                &#8722;
              </button>
              <span aria-live="polite">{quantity}</span>
              <button
                type="button"
                aria-label={t("Increase quantity")}
                onClick={() => changeQuantity(1)}
                disabled={quantity >= maxQty || !hasStock}
              >
                +
              </button>
            </div>
            <button
              type="button"
              className="as-btn as-btn-primary as-add-btn"
              onClick={handleAdd}
              disabled={!hasStock || adding}
            >
              {adding
                ? t("Adding...")
                : hasStock
                  ? t("Add to cart")
                  : t("Out of stock")}
            </button>
          </div>

          {store ? (
            <div className="as-store-facts">
              {store.address ? (
                <span>
                  <strong>{t("Store address")}:</strong> {store.address}
                </span>
              ) : null}
              {store.phone ? (
                <span>
                  <strong>{t("Phone")}:</strong> {store.phone}
                </span>
              ) : null}
            </div>
          ) : null}
        </div>
      </div>

      {related.length > 0 ? (
        <RailSection
          eyebrow={store?.name || undefined}
          title={t("More from this store")}
          ariaLabel={t("More from this store")}
        >
          {related.map((entry) => (
            <ProductCard key={entry.id} item={entry} />
          ))}
        </RailSection>
      ) : null}
    </div>
  );
};

export default ProductPage;
