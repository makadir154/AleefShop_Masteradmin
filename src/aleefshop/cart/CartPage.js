import { useEffect, useMemo, useRef, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import toast from "react-hot-toast";
import { useSelector } from "react-redux";
import { getAmountWithSign } from "helper-functions/CardHelpers";
import { getModuleId } from "helper-functions/getModuleId";
import { getToken } from "helper-functions/getToken";
import {
  getCouponDiscount,
  getProductDiscount,
  getSubTotalPrice,
  getTaxableTotalPrice,
} from "utils/CustomFunctions";
import {
  addItemToWishlist,
  applyCouponCode,
  cartErrorMessage,
  clearCart,
  fetchCartList,
  getSavedForLater,
  isItemAvailable,
  storeCoupon,
  maxItemQuantity,
  removeCartItem,
  removeSavedItem,
  saveItemForLater,
  updateCartQuantity,
} from "../adapters/cartAdapter";
import { addProductToCart } from "../adapters/productAdapter";
import { fetchCheckoutStore } from "../adapters/checkoutAdapter";
import { fetchStoreCoupons } from "../adapters/storeAdapter";
import { HOOK_EVENTS, runHook } from "../hooks";
import CartSummary from "./CartSummary";

const refreshShellCart = () => {
  window.dispatchEvent(new CustomEvent("aleefshop:cart-refresh"));
};

const initials = (name = "") =>
  name
    .split(" ")
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase())
    .join("");

const CartThumb = ({ item }) =>
  item?.image_full_url ? (
    <img src={item.image_full_url} alt={item.name || ""} loading="lazy" />
  ) : (
    <span aria-hidden="true">{initials(item?.name)}</span>
  );

const CartPage = () => {
  const { t } = useTranslation();
  const router = useRouter();
  const { configData } = useSelector((state) => state.configData);
  const moduleId = getModuleId();

  const [loading, setLoading] = useState(true);
  const [failed, setFailed] = useState(false);
  const [items, setItems] = useState([]);
  const [saved, setSaved] = useState([]);
  const [pendingId, setPendingId] = useState(null);
  const [bulkBusy, setBulkBusy] = useState(false);
  const [coupon, setCoupon] = useState(null);
  const [couponInput, setCouponInput] = useState("");
  const [couponBusy, setCouponBusy] = useState(false);
  const [couponError, setCouponError] = useState("");
  const [coupons, setCoupons] = useState([]);
  const [storeDetails, setStoreDetails] = useState(null);
  const alive = useRef(true);

  useEffect(() => {
    alive.current = true;
    return () => {
      alive.current = false;
    };
  }, []);

  useEffect(() => {
    setSaved(getSavedForLater());
  }, []);

  const load = async () => {
    setLoading(true);
    setFailed(false);
    const result = await fetchCartList(moduleId);
    if (!alive.current) return;
    if (!result.ok) {
      setFailed(true);
      setItems([]);
    } else {
      setItems(result.items);
    }
    setLoading(false);
  };

  useEffect(() => {
    load();
  }, [moduleId]);

  const storeId = items[0]?.store_id || 0;
  const storeName = items[0]?.store_name || "";

  useEffect(() => {
    if (!storeId) {
      setCoupons([]);
      return;
    }
    let active = true;
    fetchStoreCoupons({ storeId, moduleId }).then((list) => {
      if (active) setCoupons(list);
    });
    fetchCheckoutStore(storeId, moduleId).then((result) => {
      if (active && result.ok) setStoreDetails(result.store);
    });
    return () => {
      active = false;
    };
  }, [storeId, moduleId]);

  const totals = useMemo(() => {
    if (!items.length) return { subtotal: 0, discount: 0, couponDiscount: 0, tax: 0, total: 0 };
    const subtotal = getSubTotalPrice(items) || 0;
    const discount = getProductDiscount(items) || 0;
    const taxIncluded = Number(configData?.tax_included) === 1;
    const storeForCalc = { id: storeId, tax: storeDetails?.tax || 0 };
    const freeDelivery = coupon?.coupon_type === "free_delivery";
    const couponDiscount =
      coupon && !freeDelivery
        ? Number(getCouponDiscount(coupon, storeForCalc, items)) || 0
        : 0;
    const tax = taxIncluded
      ? 0
      : getTaxableTotalPrice(items, coupon, storeForCalc, 0) || 0;
    const round2 = (value) => Math.round((Number(value) || 0) * 100) / 100;
    const total = Math.max(subtotal - discount - couponDiscount + tax, 0);
    return {
      subtotal: round2(subtotal),
      discount: round2(discount),
      couponDiscount: round2(couponDiscount),
      tax: round2(tax),
      total: round2(total),
      freeDelivery,
    };
  }, [items, coupon, storeId, storeDetails, configData?.tax_included]);

  const applyRows = (nextItems) => {
    setItems(nextItems);
    refreshShellCart();
    if (!nextItems.length) {
      setCoupon(null);
      storeCoupon(null);
    }
  };

  const changeQuantity = async (item, nextQty) => {
    const max = maxItemQuantity(item);
    if (nextQty < 1) return;
    if (max !== undefined && nextQty > max) {
      toast.error(`${t("Maximum quantity")}: ${max}`);
      return;
    }
    setPendingId(item.cartItemId);
    const request = { item, quantity: nextQty, moduleId };
    const decision = await runHook(HOOK_EVENTS.cartBeforeUpdate, request);
    if (decision?.cancel) {
      setPendingId(null);
      return;
    }
    const result = await updateCartQuantity({ moduleId, item, quantity: nextQty });
    if (!alive.current) return;
    setPendingId(null);
    if (!result.ok) {
      toast.error(result.error || t("Could not update quantity."));
      return;
    }
    applyRows(result.items);
  };

  const handleRemove = async (item) => {
    setPendingId(item.cartItemId);
    const result = await removeCartItem({ moduleId, cartItemId: item.cartItemId });
    if (!alive.current) return;
    setPendingId(null);
    if (!result.ok) {
      toast.error(result.error || t("Could not remove the item."));
      return;
    }
    applyRows(result.items);
  };

  const handleClear = async () => {
    setBulkBusy(true);
    const result = await clearCart(moduleId);
    if (!alive.current) return;
    setBulkBusy(false);
    if (!result.ok) {
      toast.error(result.error || t("Could not clear the cart."));
      return;
    }
    applyRows([]);
    toast.success(t("Cart cleared"));
  };

  const handleSaveForLater = async (item) => {
    saveItemForLater(item, moduleId);
    setSaved(getSavedForLater());
    await handleRemove(item);
  };

  const handleMoveToWishlist = async (item) => {
    if (!getToken()) {
      toast.error(t("Please login"));
      return;
    }
    setPendingId(item.cartItemId);
    const result = await addItemToWishlist(item.id);
    setPendingId(null);
    if (!result.ok) {
      toast.error(result.error || t("Could not add to wishlist."));
      return;
    }
    toast.success(t("Added to wishlist"));
    await handleRemove(item);
  };

  const handleAddSaved = async (entry) => {
    const result = await addProductToCart({
      item: {
        id: entry.id,
        price: Number(entry.price) || 0,
        module_type: entry.module_type,
      },
      quantity: 1,
      moduleId: entry.module_id || moduleId,
    });
    if (!result.ok) {
      toast.error(result.error || t("Could not add to cart."));
      return;
    }
    removeSavedItem(entry.id);
    setSaved(getSavedForLater());
    await load();
    refreshShellCart();
    toast.success(t("Added to cart"));
  };

  const handleRemoveSaved = (entry) => {
    removeSavedItem(entry.id);
    setSaved(getSavedForLater());
  };

  const handleApplyCoupon = async (rawCode) => {
    const code = (rawCode || couponInput).trim();
    if (!code) return;
    setCouponBusy(true);
    setCouponError("");
    const request = { code, storeId, moduleId, items };
    runHook(HOOK_EVENTS.cartBeforeCoupon, request);
    const result = await applyCouponCode({
      moduleId,
      code: request.code,
      storeId: request.storeId,
    });
    setCouponBusy(false);
    if (!result.ok) {
      setCouponError(result.error || t("This coupon is not valid."));
      return;
    }
    setCoupon(result.coupon);
    storeCoupon(result.coupon);
    setCouponInput(code);
    toast.success(t("Coupon applied"));
  };

  const removeCoupon = () => {
    setCoupon(null);
    storeCoupon(null);
    setCouponInput("");
    setCouponError("");
  };

  const canCheckout = items.length > 0 && !loading && !failed;

  return (
    <div className="as-wrap as-cart-page">
      <div className="as-head">
        <div>
          <p className="as-eyebrow">{t("Your cart")}</p>
          <h1>{t("Cart")}</h1>
        </div>
        {items.length > 0 && (
          <button
            type="button"
            className="as-btn as-btn-ghost"
            onClick={handleClear}
            disabled={bulkBusy}
          >
            {t("Clear cart")}
          </button>
        )}
      </div>

      {loading && <div className="as-panel as-cart-skeleton" aria-busy="true" />}

      {!loading && failed && (
        <div className="as-panel as-empty" role="alert">
          <p>{t("Could not load your cart.")}</p>
          <button type="button" className="as-btn as-btn-primary" onClick={load}>
            {t("Try again")}
          </button>
        </div>
      )}

      {!loading && !failed && items.length === 0 && (
        <div className="as-panel as-empty">
          <p>{t("Your cart is empty")}</p>
          <Link href="/home" className="as-btn as-btn-primary">
            {t("Continue shopping")}
          </Link>
        </div>
      )}

      {!loading && !failed && items.length > 0 && (
        <div className="as-cart-layout">
          <section className="as-panel as-cart-group" aria-label={storeName || t("Items")}>
            <div className="as-cart-store">
              <h2>{storeName || t("Your items")}</h2>
              {storeId > 0 && (
                <Link href={`/store/${storeId}`} className="as-link">
                  {t("View store")}
                </Link>
              )}
            </div>
            <ul className="as-cart-list">
              {items.map((item) => {
                const unavailable = !isItemAvailable(item);
                const max = maxItemQuantity(item);
                const busy = pendingId === item.cartItemId;
                return (
                  <li
                    key={item.cartItemId}
                    className={`as-cart-row${unavailable ? " is-unavailable" : ""}`}
                  >
                    <Link
                      href={`/product/${item.slug}?module_id=${item.module_id || moduleId}`}
                      className="as-cart-thumb"
                      aria-label={item.name}
                    >
                      <CartThumb item={item} />
                    </Link>
                    <div className="as-cart-info">
                      <Link
                        href={`/product/${item.slug}?module_id=${item.module_id || moduleId}`}
                        className="as-cart-name"
                      >
                        {item.name}
                      </Link>
                      <span className="as-cart-unit">
                        {getAmountWithSign(item.price)}
                      </span>
                      {unavailable && (
                        <span className="as-badge is-bad">{t("Out of stock")}</span>
                      )}
                    </div>
                    <div className="as-qty as-cart-qty">
                      <button
                        type="button"
                        onClick={() => changeQuantity(item, item.quantity - 1)}
                        disabled={busy || item.quantity <= 1}
                        aria-label={t("Decrease quantity")}
                      >
                        −
                      </button>
                      <span>{item.quantity}</span>
                      <button
                        type="button"
                        onClick={() => changeQuantity(item, item.quantity + 1)}
                        disabled={busy || (max !== undefined && item.quantity >= max)}
                        aria-label={t("Increase quantity")}
                      >
                        +
                      </button>
                    </div>
                    <div className="as-cart-line">{getAmountWithSign(item.totalPrice)}</div>
                    <div className="as-cart-actions">
                      <button
                        type="button"
                        className="as-link-btn"
                        onClick={() => handleSaveForLater(item)}
                        disabled={busy}
                      >
                        {t("Save for later")}
                      </button>
                      <button
                        type="button"
                        className="as-link-btn"
                        onClick={() => handleMoveToWishlist(item)}
                        disabled={busy}
                      >
                        {t("Move to wishlist")}
                      </button>
                      <button
                        type="button"
                        className="as-link-btn is-danger"
                        onClick={() => handleRemove(item)}
                        disabled={busy}
                      >
                        {t("Remove")}
                      </button>
                    </div>
                  </li>
                );
              })}
            </ul>
          </section>

          <aside className="as-panel as-cart-side">
            <div className="as-coupon-box">
              <h3>{t("Coupon")}</h3>
              <div className="as-coupon-row">
                <input
                  type="text"
                  value={coupon ? coupon.code : couponInput}
                  onChange={(e) => setCouponInput(e.target.value)}
                  placeholder={t("Enter coupon code")}
                  aria-label={t("Coupon code")}
                  disabled={Boolean(coupon)}
                />
                {coupon ? (
                  <button type="button" className="as-btn as-btn-ghost" onClick={removeCoupon}>
                    {t("Remove")}
                  </button>
                ) : (
                  <button
                    type="button"
                    className="as-btn as-btn-primary"
                    onClick={() => handleApplyCoupon()}
                    disabled={couponBusy || !couponInput.trim()}
                  >
                    {t("Apply")}
                  </button>
                )}
              </div>
              {couponError && (
                <p className="as-form-error" role="alert">
                  {couponError}
                </p>
              )}
              {coupon && (
                <p className="as-coupon-ok">
                  {t("Applied")}: <strong>{coupon.code}</strong>
                  {coupon.title ? ` — ${coupon.title}` : ""}
                </p>
              )}
              {!coupon && coupons.length > 0 && (
                <ul className="as-coupon-list">
                  {coupons.map((entry) => (
                    <li key={entry.id || entry.code}>
                      <span>
                        <strong>{entry.code}</strong>
                        {entry.title ? ` — ${entry.title}` : ""}
                      </span>
                      <button
                        type="button"
                        className="as-link-btn"
                        onClick={() => handleApplyCoupon(entry.code)}
                      >
                        {t("Apply")}
                      </button>
                    </li>
                  ))}
                </ul>
              )}
            </div>

            <CartSummary totals={totals} coupon={coupon} />

            <button
              type="button"
              className="as-btn as-btn-primary as-cart-checkout"
              disabled={!canCheckout}
              onClick={() => router.push("/checkout")}
            >
              {t("Proceed to checkout")}
            </button>
            <p className="as-cart-note">
              {t("Delivery fee is calculated at checkout from your address.")}
            </p>
          </aside>
        </div>
      )}

      {saved.length > 0 && (
        <section className="as-section as-cart-saved">
          <div className="as-head">
            <h2>{t("Saved for later")}</h2>
          </div>
          <ul className="as-cart-list as-panel">
            {saved.map((entry) => (
              <li key={entry.id} className="as-cart-row">
                <span className="as-cart-thumb">
                  {entry.image_full_url ? (
                    <img src={entry.image_full_url} alt={entry.name || ""} loading="lazy" />
                  ) : (
                    <span aria-hidden="true">{initials(entry.name)}</span>
                  )}
                </span>
                <div className="as-cart-info">
                  <Link
                    href={`/product/${entry.slug}?module_id=${entry.module_id || moduleId}`}
                    className="as-cart-name"
                  >
                    {entry.name}
                  </Link>
                  <span className="as-cart-unit">{getAmountWithSign(entry.price)}</span>
                </div>
                <div className="as-cart-actions">
                  <button
                    type="button"
                    className="as-btn as-btn-primary"
                    onClick={() => handleAddSaved(entry)}
                  >
                    {t("Add to cart")}
                  </button>
                  <button
                    type="button"
                    className="as-link-btn is-danger"
                    onClick={() => handleRemoveSaved(entry)}
                  >
                    {t("Remove")}
                  </button>
                </div>
              </li>
            ))}
          </ul>
        </section>
      )}
    </div>
  );
};

export default CartPage;
