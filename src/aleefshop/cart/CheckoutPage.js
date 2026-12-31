import { useEffect, useMemo, useRef, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import { useSelector } from "react-redux";
import { baseUrl } from "api-manage/MainApi";
import { getAmountWithSign } from "helper-functions/CardHelpers";
import { getModuleId } from "helper-functions/getModuleId";
import { getGuestId, getToken } from "helper-functions/getToken";
import { handleDistance } from "utils/CustomFunctions";
import {
  applyCouponCode,
  ensureCartGuestId,
  fetchCartList,
  getStoredCoupon,
  isItemAvailable,
  storeCoupon,
} from "../adapters/cartAdapter";
import {
  buildOrderPayload,
  computeTotals,
  fetchAddressList,
  fetchCheckoutStore,
  fetchCustomerProfile,
  fetchDistance,
  fetchOfflinePaymentMethods,
  fetchVehicleExtraCharge,
  fetchZoneForPoint,
  getPaymentOptions,
  placeOrder,
} from "../adapters/checkoutAdapter";
import { HOOK_EVENTS, runHook } from "../hooks";
import CartSummary from "./CartSummary";
import CheckoutAddress from "./CheckoutAddress";
import OfflinePaymentPanel from "./OfflinePaymentPanel";

const refreshShellCart = () => {
  window.dispatchEvent(new CustomEvent("aleefshop:cart-refresh"));
};

const PAYMENT_LABELS = {
  cash_on_delivery: "Cash on delivery",
  wallet: "Wallet",
  digital_payment: "Card / Mobile banking",
  offline_payment: "Offline payment",
};

const CheckoutPage = () => {
  const { t } = useTranslation();
  const router = useRouter();
  const { configData } = useSelector((state) => state.configData);
  const moduleId = getModuleId();
  const signedIn = typeof window !== "undefined" && Boolean(getToken());

  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState("");
  const [items, setItems] = useState([]);
  const [store, setStore] = useState(null);
  const [coupon, setCoupon] = useState(null);
  const [profile, setProfile] = useState(null);
  const [addresses, setAddresses] = useState([]);
  const [selectedAddressId, setSelectedAddressId] = useState(null);
  const [guestContact, setGuestContact] = useState({ name: "", phone: "", email: "" });
  const [guestAddress, setGuestAddress] = useState({
    house: "",
    floor: "",
    road: "",
    address: "",
    latitude: "",
    longitude: "",
  });
  const [orderType, setOrderType] = useState("delivery");
  const [instruction, setInstruction] = useState("");
  const [paymentMethod, setPaymentMethod] = useState("");
  const [gatewayId, setGatewayId] = useState(null);
  const [zone, setZone] = useState(null);
  const [zoneData, setZoneData] = useState(null);
  const [distanceData, setDistanceData] = useState(null);
  const [extraCharge, setExtraCharge] = useState(0);
  const [offlineMethods, setOfflineMethods] = useState([]);
  const [placing, setPlacing] = useState(false);
  const [placeError, setPlaceError] = useState("");
  const [placed, setPlaced] = useState(null);
  const [offlineSubmitted, setOfflineSubmitted] = useState(false);
  const alive = useRef(true);

  useEffect(() => {
    alive.current = true;
    return () => {
      alive.current = false;
    };
  }, []);

  const loadAddresses = async () => {
    const result = await fetchAddressList();
    if (!alive.current || !result.ok) return;
    setAddresses(result.addresses);
    setSelectedAddressId(
      (current) =>
        current ?? result.addresses[0]?.id ?? null
    );
  };

  useEffect(() => {
    (async () => {
      setLoading(true);
      setLoadError("");
      const cart = await fetchCartList(moduleId);
      if (!alive.current) return;
      if (!cart.ok) {
        setLoadError(cart.error || t("Could not load your cart."));
        setLoading(false);
        return;
      }
      setItems(cart.items);
      if (!cart.items.length) {
        setLoading(false);
        return;
      }
      if (!getToken()) await ensureCartGuestId(moduleId);
      const storeId = cart.items[0].store_id;
      const [storeRes, profileRes, offlineRes] = await Promise.all([
        fetchCheckoutStore(storeId, moduleId),
        fetchCustomerProfile(),
        fetchOfflinePaymentMethods(),
      ]);
      if (!alive.current) return;
      setStore(storeRes.ok ? storeRes.store : null);
      if (profileRes.ok) setProfile(profileRes.profile);
      setOfflineMethods(offlineRes.methods || []);
      const savedCoupon = getStoredCoupon();
      if (savedCoupon) {
        const couponRes = await applyCouponCode({
          moduleId,
          code: savedCoupon.code,
          storeId,
        });
        if (!alive.current) return;
        if (couponRes.ok) setCoupon(couponRes.coupon);
        else storeCoupon(null);
      }
      await loadAddresses();
      if (!alive.current) return;
      setLoading(false);
    })();
  }, [moduleId]);

  const storePoint = useMemo(
    () =>
      store
        ? { latitude: Number(store.latitude), longitude: Number(store.longitude) }
        : null,
    [store]
  );
  const selectedAddress = useMemo(
    () =>
      addresses.find((a) => Number(a.id) === Number(selectedAddressId)) || null,
    [addresses, selectedAddressId]
  );

  // Where the order goes: a delivery address, or the store for take-away.
  const destination = useMemo(() => {
    if (orderType !== "delivery") return storePoint;
    if (signedIn) {
      return selectedAddress
        ? { latitude: selectedAddress.latitude, longitude: selectedAddress.longitude }
        : null;
    }
    const lat = Number(guestAddress.latitude);
    const lng = Number(guestAddress.longitude);
    return Number.isFinite(lat) && Number.isFinite(lng) && lat && lng
      ? { latitude: lat, longitude: lng }
      : null;
  }, [orderType, storePoint, signedIn, selectedAddress, guestAddress.latitude, guestAddress.longitude]);

  const destLat = destination?.latitude;
  const destLng = destination?.longitude;

  useEffect(() => {
    if (destLat == null || destLng == null) {
      setZone(null);
      setZoneData(null);
      setDistanceData(null);
      setExtraCharge(0);
      return undefined;
    }
    let active = true;
    (async () => {
      const zr = await fetchZoneForPoint({ lat: destLat, lng: destLng });
      if (!active) return;
      setZone(zr.ok ? zr.zone : null);
      setZoneData(zr.ok ? zr.zoneData : null);
      if (orderType !== "delivery" || !storePoint) {
        setDistanceData(null);
        setExtraCharge(0);
        return;
      }
      const dd = await fetchDistance(storePoint, { latitude: destLat, longitude: destLng });
      if (!active) return;
      setDistanceData(dd);
      const km = handleDistance(dd?.rows?.[0]?.elements, storePoint, {
        latitude: destLat,
        longitude: destLng,
      });
      const extra = await fetchVehicleExtraCharge(km);
      if (active) setExtraCharge(extra);
    })();
    return () => {
      active = false;
    };
  }, [destLat, destLng, orderType, storePoint]);

  const paymentOptions = useMemo(() => {
    const options = getPaymentOptions(configData, zone);
    return options.filter(
      (option) =>
        (option.key !== "offline_payment" || offlineMethods.length > 0) &&
        (option.key !== "wallet" || signedIn)
    );
  }, [configData, zone, offlineMethods, signedIn]);

  useEffect(() => {
    if (!zone) return;
    if (!paymentOptions.some((option) => option.key === paymentMethod)) {
      setPaymentMethod(paymentOptions[0]?.key || "");
    }
  }, [paymentOptions, zone, paymentMethod]);

  const digitalGateways =
    paymentOptions.find((option) => option.key === "digital_payment")?.gateways || [];
  useEffect(() => {
    if (paymentMethod !== "digital_payment") return;
    if (!digitalGateways.some((g) => Number(g.id) === Number(gatewayId))) {
      setGatewayId(digitalGateways[0]?.id ?? null);
    }
  }, [paymentMethod, digitalGateways, gatewayId]);

  const totals = useMemo(() => {
    const additional =
      Number(configData?.additional_charge_status) === 1
        ? Number(configData?.additional_charge) || 0
        : 0;
    return computeTotals({
      items,
      store,
      config: configData,
      coupon,
      zoneData,
      distanceData,
      origin: storePoint,
      destination: destination ? { latitude: destLat, longitude: destLng } : null,
      orderType,
      additionalCharge: additional,
      extraCharge: orderType === "delivery" ? extraCharge : 0,
    });
  }, [items, store, configData, coupon, zoneData, distanceData, storePoint, destination, destLat, destLng, orderType, extraCharge]);

  const walletBalance = Number(profile?.wallet_balance || 0);
  const walletShort =
    paymentMethod === "wallet" && walletBalance < Number(totals.total || 0);
  const unavailableItems = useMemo(
    () => items.filter((item) => !isItemAvailable(item)),
    [items]
  );

  const contact = signedIn
    ? selectedAddress
      ? { name: selectedAddress.name, phone: selectedAddress.phone, email: selectedAddress.email }
      : null
    : {
        name: guestContact.name.trim(),
        phone: guestContact.phone.trim(),
        email: guestContact.email.trim(),
      };

  let blockedReason = "";
  if (unavailableItems.length > 0) blockedReason = t("Some items are out of stock. Remove them from the cart to continue.");
  else if (orderType === "delivery" && !destination) blockedReason = t("Choose a delivery address with a location.");
  else if (orderType === "delivery" && !store) blockedReason = t("Could not load the store for this cart.");
  else if (orderType === "delivery" && !zone) blockedReason = t("Service is not available at this location.");
  else if (orderType === "delivery" && !distanceData) blockedReason = t("Could not calculate the delivery distance.");
  else if (!contact?.name || !contact?.phone) blockedReason = t("Contact name and phone are required.");
  else if (!paymentMethod) blockedReason = t("Choose a payment method.");
  else if (walletShort) blockedReason = t("Wallet balance is below total amount.");

  const placeDisabled = placing || Boolean(blockedReason);

  const handlePlaceOrder = async () => {
    if (blockedReason) return;
    setPlaceError("");
    const addressPayload =
      orderType === "take_away"
        ? {
            address: store?.address || store?.name || "",
            addressType: "take_away",
            house: "",
            floor: "",
            road: "",
            latitude: Number(store?.latitude) || 0,
            longitude: Number(store?.longitude) || 0,
          }
        : signedIn
        ? {
            address: selectedAddress.address,
            addressType: selectedAddress.addressType,
            house: selectedAddress.house,
            floor: selectedAddress.floor,
            road: selectedAddress.road,
            latitude: selectedAddress.latitude,
            longitude: selectedAddress.longitude,
          }
        : {
            address: guestAddress.address.trim(),
            addressType: "Home",
            house: guestAddress.house,
            floor: guestAddress.floor,
            road: guestAddress.road,
            latitude: Number(guestAddress.latitude),
            longitude: Number(guestAddress.longitude),
          };
    const distanceKm =
      orderType === "delivery"
        ? handleDistance(distanceData?.rows?.[0]?.elements, storePoint, destination)
        : 0;
    const guestId = signedIn ? null : getGuestId();
    const payload = buildOrderPayload({
      items,
      store,
      coupon,
      address: addressPayload,
      contact,
      orderType,
      paymentMethod,
      distance: distanceKm,
      orderAmount: totals.total,
      deliveryInstruction: instruction.trim(),
      guestId,
      isGuest: !signedIn,
    });
    const hookRequest = runHook(HOOK_EVENTS.checkoutBeforePlace, {
      payload,
      items,
      store,
      orderType,
      paymentMethod,
    });
    if (hookRequest.cancel) return;

    setPlacing(true);
    const result = await placeOrder({ moduleId, payload: hookRequest.payload });
    if (!alive.current) return;
    setPlacing(false);
    if (!result.ok) {
      setPlaceError(result.error || t("Could not place the order."));
      return;
    }
    storeCoupon(null);
    refreshShellCart();
    const order = result.order;
    if (paymentMethod === "digital_payment") {
      const customerId = profile?.id || order.user_id || guestId;
      const callBackUrl = signedIn
        ? `${window.location.origin}/profile?page=my-orders`
        : `${window.location.origin}/home`;
      window.location.href = `${baseUrl}/payment-mobile?order_id=${order.order_id}&customer_id=${customerId}&payment_platform=web&callback=${callBackUrl}&payment_method=digital_payment`;
      return;
    }
    setPlaced(order);
  };

  // ---- render ------------------------------------------------------------

  if (placed) {
    const offlinePending =
      paymentMethod === "offline_payment" && !offlineSubmitted;
    return (
      <div className="as-wrap as-section as-checkout-success">
        <div className="as-panel as-success-card">
          <span className="as-badge is-ok">{t("Order placed")}</span>
          <h1>{t("Thank you! Your order has been placed.")}</h1>
          <dl className="as-kv">
            <div>
              <dt>{t("Order ID")}</dt>
              <dd>#{placed.order_id}</dd>
            </div>
            <div>
              <dt>{t("Total")}</dt>
              <dd>{getAmountWithSign(placed.total_ammount ?? totals.total)}</dd>
            </div>
            <div>
              <dt>{t("Payment")}</dt>
              <dd>{t(PAYMENT_LABELS[paymentMethod] || paymentMethod)}</dd>
            </div>
          </dl>
          {offlinePending ? (
            <OfflinePaymentPanel
              methods={offlineMethods}
              order={placed}
              guestId={signedIn ? null : getGuestId()}
              onSubmitted={() => setOfflineSubmitted(true)}
            />
          ) : (
            <>
              {paymentMethod === "offline_payment" && (
                <p className="as-muted">
                  {t("Payment information received. We will verify it and confirm your order.")}
                </p>
              )}
              <div className="as-form-actions">
                <button
                  type="button"
                  className="as-btn as-btn-primary"
                  onClick={() => router.push("/track-order")}
                >
                  {t("Track your order")}
                </button>
                <Link href="/home" className="as-btn as-btn-ghost">
                  {t("Continue shopping")}
                </Link>
              </div>
            </>
          )}
        </div>
      </div>
    );
  }

  if (loading) {
    return (
      <div className="as-wrap as-section">
        <div className="as-panel as-empty">{t("Loading checkout...")}</div>
      </div>
    );
  }

  if (loadError) {
    return (
      <div className="as-wrap as-section">
        <div className="as-panel as-empty" role="alert">
          <p>{loadError}</p>
          <button type="button" className="as-btn as-btn-primary" onClick={() => window.location.reload()}>
            {t("Try again")}
          </button>
        </div>
      </div>
    );
  }

  if (!items.length) {
    return (
      <div className="as-wrap as-section">
        <div className="as-panel as-empty">
          <h1>{t("Your cart is empty")}</h1>
          <p className="as-muted">{t("Add items to your cart before checking out.")}</p>
          <Link href="/home" className="as-btn as-btn-primary">
            {t("Browse products")}
          </Link>
        </div>
      </div>
    );
  }

  const canTakeAway =
    Number(configData?.takeaway_status) === 1 && Boolean(store?.take_away);

  return (
    <div className="as-wrap as-section as-checkout">
      <div className="as-head">
        <button type="button" className="as-link-btn" onClick={() => router.push("/cart")}>
          ← {t("Back to cart")}
        </button>
        <h1>{t("Checkout")}</h1>
      </div>

      <div className="as-checkout-grid">
        <div className="as-checkout-main">
          <section className="as-panel">
            <h2 className="as-checkout-title">1. {t("Order type")}</h2>
            <div className="as-order-type">
              <button
                type="button"
                className={`as-choice${orderType === "delivery" ? " is-selected" : ""}`}
                onClick={() => setOrderType("delivery")}
                disabled={placing}
              >
                {t("Home delivery")}
              </button>
              {canTakeAway && (
                <button
                  type="button"
                  className={`as-choice${orderType === "take_away" ? " is-selected" : ""}`}
                  onClick={() => setOrderType("take_away")}
                  disabled={placing}
                >
                  {t("Self pickup")}
                </button>
              )}
            </div>
          </section>

          {orderType === "delivery" && (
            <section className="as-panel">
              <h2 className="as-checkout-title">2. {t("Delivery address")}</h2>
              <CheckoutAddress
                signedIn={signedIn}
                addresses={addresses}
                selectedId={selectedAddressId}
                onSelect={setSelectedAddressId}
                onAddressAdded={loadAddresses}
                guestContact={guestContact}
                setGuestContact={setGuestContact}
                guestAddress={guestAddress}
                setGuestAddress={setGuestAddress}
                disabled={placing}
              />
              {destination && !loading && (
                <p className={`as-checkout-hint${zone ? " is-ok" : " is-bad"}`}>
                  {zone
                    ? `${t("Delivering from")} ${store?.name || ""} · ${t("delivery zone")}: ${zone.name}`
                    : t("Service is not available at this location.")}
                </p>
              )}
              <label className="as-checkout-instruction">
                <span>{t("Delivery instructions (optional)")}</span>
                <textarea
                  rows={2}
                  value={instruction}
                  onChange={(e) => setInstruction(e.target.value)}
                  placeholder={t("e.g. Call me when you arrive")}
                  disabled={placing}
                />
              </label>
            </section>
          )}

          <section className="as-panel">
            <h2 className="as-checkout-title">
              {orderType === "delivery" ? "3." : "2."} {t("Payment method")}
            </h2>
            {!zone ? (
              <p className="as-muted">
                {orderType === "delivery"
                  ? t("Choose a delivery address to see payment options.")
                  : t("Loading payment options...")}
              </p>
            ) : paymentOptions.length === 0 ? (
              <p className="as-muted" role="alert">
                {t("No payment method is available for this order.")}
              </p>
            ) : (
              <ul className="as-payment-list">
                {paymentOptions.map((option) => (
                  <li key={option.key}>
                    <label
                      className={`as-payment-option${
                        paymentMethod === option.key ? " is-selected" : ""
                      }`}
                    >
                      <input
                        type="radio"
                        name="payment-method"
                        value={option.key}
                        checked={paymentMethod === option.key}
                        onChange={() => setPaymentMethod(option.key)}
                        disabled={placing}
                      />
                      <span>
                        {option.key === "cash_on_delivery" && orderType === "take_away"
                          ? t("Cash on pickup")
                          : t(PAYMENT_LABELS[option.key] || option.key)}
                        {option.key === "wallet" && signedIn && (
                          <small>
                            {t("Balance")}: {getAmountWithSign(walletBalance)}
                            {walletShort && (
                              <strong className="is-bad"> · {t("Not enough balance")}</strong>
                            )}
                          </small>
                        )}
                      </span>
                    </label>
                    {option.key === "digital_payment" &&
                      paymentMethod === "digital_payment" && (
                        <div className="as-gateway-list">
                          {digitalGateways.map((gateway) => (
                            <label key={gateway.id} className="as-payment-option is-sub">
                              <input
                                type="radio"
                                name="payment-gateway"
                                checked={Number(gatewayId) === Number(gateway.id)}
                                onChange={() => setGatewayId(gateway.id)}
                                disabled={placing}
                              />
                              <span>{gateway.name}</span>
                            </label>
                          ))}
                        </div>
                      )}
                  </li>
                ))}
              </ul>
            )}
            {paymentMethod === "offline_payment" && (
              <p className="as-muted">
                {t("Place the order first, then send your payment details.")}
              </p>
            )}
          </section>
        </div>

        <aside className="as-checkout-side">
          <div className="as-panel as-checkout-summary">
            <h2 className="as-checkout-title">{t("Order summary")}</h2>
            <ul className="as-checkout-items">
              {items.map((item) => (
                <li key={item.id}>
                  <span>
                    {item.name}
                    <small>× {item.quantity}</small>
                  </span>
                  <strong>{getAmountWithSign(Number(item.totalPrice) || 0)}</strong>
                </li>
              ))}
            </ul>
            <CartSummary totals={totals} coupon={coupon} />
            {orderType === "delivery" && store && (
              <p className="as-checkout-hint">
                {t("Store")}: {store.name}
              </p>
            )}
            {blockedReason && (
              <p className="as-form-error" role="alert">
                {blockedReason}
              </p>
            )}
            {placeError && (
              <p className="as-form-error" role="alert">
                {placeError}
              </p>
            )}
            <button
              type="button"
              className="as-btn as-btn-primary as-place-order"
              onClick={handlePlaceOrder}
              disabled={placeDisabled}
            >
              {placing ? t("Placing order...") : `${t("Place order")} · ${getAmountWithSign(totals.total)}`}
            </button>
          </div>
        </aside>
      </div>
    </div>
  );
};

export default CheckoutPage;
