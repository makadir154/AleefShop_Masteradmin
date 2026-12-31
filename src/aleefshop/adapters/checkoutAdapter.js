import MainApi from "../../api-manage/MainApi";
import { getToken } from "helper-functions/getToken";
import { getModuleId } from "helper-functions/getModuleId";
import {
  getCalculatedTotal,
  getCouponDiscount,
  getDeliveryFees,
  getProductDiscount,
  getSubTotalPrice,
  getTaxableTotalPrice,
} from "utils/CustomFunctions";
import { cartErrorMessage } from "./cartAdapter";

// Adapter between the Laravel checkout endpoints and the new Checkout page.
// Money maths reuses the legacy helpers so the shown total matches what the
// backend recomputes on place_order.

const pinModule = (moduleId) => ({
  headers: { moduleId: String(moduleId || getModuleId() || "") },
});

export const fetchCheckoutStore = async (storeId, moduleId) => {
  if (!storeId) return { ok: false, store: null, error: "" };
  try {
    const { data } = await MainApi.get(
      `/api/v1/stores/details/${storeId}`,
      pinModule(moduleId)
    );
    if (!data || data.id === undefined) {
      return { ok: false, store: null, error: "Store not found." };
    }
    return { ok: true, store: data, error: "" };
  } catch (error) {
    return {
      ok: false,
      store: null,
      error: cartErrorMessage(error, "Could not load the store."),
    };
  }
};

export const fetchCustomerProfile = async () => {
  if (!getToken()) return { ok: false, profile: null };
  try {
    const { data } = await MainApi.get("/api/v1/customer/info");
    return { ok: true, profile: data || null };
  } catch (error) {
    return { ok: false, profile: null };
  }
};

export const normalizeAddress = (raw) => ({
  id: raw?.id,
  addressType: raw?.address_type || "Home",
  name: raw?.contact_person_name || "",
  phone: raw?.contact_person_number || "",
  email: raw?.contact_person_email || "",
  address: raw?.address || "",
  house: raw?.house || "",
  floor: raw?.floor || "",
  road: raw?.road || "",
  latitude: Number(raw?.latitude),
  longitude: Number(raw?.longitude),
});

export const fetchAddressList = async () => {
  if (!getToken()) return { ok: false, addresses: [] };
  try {
    const { data } = await MainApi.get("/api/v1/customer/address/list?limit=50");
    const list = Array.isArray(data?.addresses)
      ? data.addresses.map(normalizeAddress)
      : [];
    return { ok: true, addresses: list };
  } catch (error) {
    return { ok: false, addresses: [] };
  }
};

export const addNewAddress = async (address) => {
  try {
    await MainApi.post("/api/v1/customer/address/add", {
      contact_person_name: address.name,
      contact_person_number: address.phone,
      contact_person_email: address.email || "",
      address_type: address.addressType || "Home",
      address: address.address,
      house: address.house || "",
      floor: address.floor || "",
      road: address.road || "",
      latitude: address.latitude,
      longitude: address.longitude,
    });
    return { ok: true, error: "" };
  } catch (error) {
    return {
      ok: false,
      error: cartErrorMessage(error, "Could not save the address."),
    };
  }
};

export const reverseGeocode = async ({ lat, lng }) => {
  try {
    const { data } = await MainApi.get(
      `/api/v1/config/geocode-api?lat=${lat}&lng=${lng}`
    );
    const address =
      data?.results?.[0]?.formatted_address ||
      data?.plus_code?.compound_code ||
      "";
    return { ok: true, address, latitude: Number(lat), longitude: Number(lng) };
  } catch (error) {
    return { ok: false, address: "", latitude: Number(lat), longitude: Number(lng) };
  }
};

// Returns the zone that contains the point, wrapped the way getDeliveryFees
// and getInfoFromZoneData expect it.
export const fetchZoneForPoint = async ({ lat, lng }) => {
  try {
    const { data } = await MainApi.get(
      `/api/v1/config/get-zone-id?lat=${lat}&lng=${lng}`
    );
    const zone = Array.isArray(data?.zone_data) ? data.zone_data[0] : null;
    if (!zone) return { ok: false, zone: null, zoneData: null };
    return { ok: true, zone, zoneData: { data: { zone_data: data.zone_data } } };
  } catch (error) {
    return { ok: false, zone: null, zoneData: null };
  }
};

export const fetchDistance = async (origin, destination) => {
  if (!origin?.latitude || !destination?.latitude) return null;
  try {
    const { data } = await MainApi.get(
      `/api/v1/config/distance-api?origin_lat=${origin.latitude}&origin_lng=${origin.longitude}&destination_lat=${destination.latitude}&destination_lng=${destination.longitude}&mode=walking`
    );
    return data || null;
  } catch (error) {
    return null;
  }
};

// Extra delivery charge for the vehicle that covers this distance, if any.
export const fetchVehicleExtraCharge = async (distanceKm) => {
  if (!distanceKm) return 0;
  try {
    const { data } = await MainApi.get(
      `/api/v1/vehicle/extra_charge?distance=${distanceKm}`
    );
    return Number(data?.extra_charges) || 0;
  } catch (error) {
    return 0;
  }
};

export const fetchOfflinePaymentMethods = async () => {
  try {
    const { data } = await MainApi.get("/api/v1/offline_payment_method_list");
    return { ok: true, methods: Array.isArray(data) ? data : [] };
  } catch (error) {
    return { ok: false, methods: [] };
  }
};

export const submitOfflinePayment = async (info) => {
  try {
    await MainApi.put("/api/v1/customer/order/offline-payment", info);
    return { ok: true, error: "" };
  } catch (error) {
    return {
      ok: false,
      error: cartErrorMessage(error, "Could not submit the payment information."),
    };
  }
};

// Payment options the zone and business settings allow, in display order.
export const getPaymentOptions = (config, zone) => {
  const options = [];
  if (!config) return options;
  if (zone?.cash_on_delivery && config?.cash_on_delivery) {
    options.push({
      key: "cash_on_delivery",
      labelKey: "cash_on_delivery",
      gateways: [],
    });
  }
  if (Number(config?.customer_wallet_status) === 1) {
    options.push({ key: "wallet", labelKey: "wallet", gateways: [] });
  }
  if (
    zone?.digital_payment &&
    config?.digital_payment_info?.digital_payment &&
    Array.isArray(config?.active_payment_method_list)
  ) {
    const gateways = config.active_payment_method_list.filter(
      (method) => method?.is_active !== false && method?.is_active !== 0
    );
    if (gateways.length > 0) {
      options.push({
        key: "digital_payment",
        labelKey: "digital",
        gateways: gateways.map((method) => ({
          id: method?.id,
          name: method?.gateway_title || method?.gateway_name || "",
          logo: method?.gateway_image_full_url || "",
        })),
      });
    }
  }
  if (Number(config?.offline_payment_status) === 1 && zone?.offline_payment) {
    options.push({ key: "offline_payment", labelKey: "offline", gateways: [] });
  }
  return options;
};

export const computeTotals = ({
  items,
  store,
  config,
  coupon,
  zoneData,
  distanceData,
  origin,
  destination,
  orderType,
  additionalCharge = 0,
  extraCharge = 0,
}) => {
  const empty = {
    subtotal: 0,
    discount: 0,
    productDiscount: 0,
    couponDiscount: 0,
    tax: 0,
    taxIncluded: false,
    deliveryFee: 0,
    additionalCharge: 0,
    total: 0,
  };
  if (!items?.length || !store) return empty;
  const freeDeliveryCoupon = coupon?.coupon_type === "free_delivery";
  const subtotal = getSubTotalPrice(items) || 0;
  const productDiscount = getProductDiscount(items, store) || 0;
  const couponDiscount = coupon ? getCouponDiscount(coupon, store, items) || 0 : 0;
  const taxIncluded = Number(config?.tax_included) === 1;
  // Legacy handleTaxIncludeExclude adds no tax line when prices include tax.
  const tax = taxIncluded ? 0 : getTaxableTotalPrice(items, coupon, store, 0) || 0;
  const rawDelivery = getDeliveryFees(
    store,
    config || {},
    items,
    distanceData,
    coupon,
    "coupon",
    orderType,
    zoneData,
    origin,
    destination,
    extraCharge
  );
  const deliveryFee =
    freeDeliveryCoupon || orderType === "take_away" ? 0 : rawDelivery || 0;
  const total =
    getCalculatedTotal(
      items,
      coupon,
      store,
      config || {},
      { data: distanceData },
      "coupon",
      orderType,
      false,
      0,
      zoneData,
      origin,
      destination,
      extraCharge,
      additionalCharge || 0,
      0,
      0
    ) || 0;
  const round2 = (value) => Math.round((Number(value) || 0) * 100) / 100;
  return {
    subtotal: round2(subtotal),
    discount: round2(productDiscount),
    productDiscount: round2(productDiscount),
    couponDiscount: round2(couponDiscount),
    tax: round2(tax),
    taxIncluded,
    deliveryFee: round2(deliveryFee),
    additionalCharge: round2(additionalCharge || 0),
    total: round2(total),
  };
};

export const buildOrderCartRow = (item) => {
  const addons = item?.selectedAddons || [];
  let runningQty = 0;
  return {
    add_on_ids: addons.map((add) => add.id),
    add_on_qtys: addons.map((add) => {
      runningQty += Number(add.quantity) || 0;
      return runningQty;
    }),
    add_ons: addons.map((add) => ({
      id: add.id,
      name: add.name,
      price: add.price,
    })),
    item_id: item?.id,
    item_campaign_id: item?.available_date_starts ? item?.id : null,
    item_type: item?.available_date_starts
      ? "AppModelsItemCampaign"
      : "AppModelsItem",
    price: item?.price,
    quantity: item?.quantity,
    variant:
      item?.module_type === "food"
        ? (item?.rawVariation || []).map((v) => v?.type)
        : [],
    variation:
      item?.module_type === "food"
        ? (item?.food_variations || []).map((variation) => ({
            name: variation.name,
            values: {
              label: (variation.values || [])
                .filter((v) => v?.isSelected)
                .map((v) => v?.label),
            },
          }))
        : item?.selectedOption?.length > 0
        ? item.selectedOption
        : [],
  };
};

export const buildOrderPayload = ({
  items,
  store,
  coupon,
  address,
  contact,
  orderType,
  paymentMethod,
  distance,
  orderAmount,
  deliveryInstruction,
  guestId,
  isGuest,
}) => ({
  cart: JSON.stringify(items.map(buildOrderCartRow)),
  address: address.address,
  address_type: address.addressType || "Home",
  house: address.house || "",
  floor: address.floor || "",
  road: address.road || "",
  lat: address.latitude,
  lng: address.longitude,
  latitude: address.latitude,
  longitude: address.longitude,
  is_buy_now: 0,
  order_type: orderType === "schedule_order" ? "delivery" : orderType,
  payment_method: paymentMethod,
  store_id: store.id,
  coupon_code: coupon?.code || undefined,
  coupon_discount_amount: coupon?.discount,
  coupon_discount_title: coupon?.title,
  discount_amount: getProductDiscount(items, store) || 0,
  distance: distance || 0,
  order_amount: orderAmount,
  dm_tips: 0,
  delivery_instruction: deliveryInstruction || "",
  guest_id: guestId || undefined,
  contact_person_name: contact.name,
  contact_person_number: contact.phone,
  contact_person_email: contact.email,
  create_new_user: 0,
  is_guest: isGuest ? 1 : 0,
  extra_packaging_amount: 0,
  schedule_at: null,
  partial_payment: 0,
});

export const placeOrder = async ({ moduleId, payload }) => {
  try {
    const { data } = await MainApi.post(
      "/api/v1/customer/order/place",
      payload,
      pinModule(moduleId)
    );
    if (!data?.order_id) {
      return { ok: false, order: null, error: data?.message || "Could not place the order." };
    }
    return { ok: true, order: data, error: "" };
  } catch (error) {
    const errors = error?.response?.data?.errors;
    const message = Array.isArray(errors) && errors.length
      ? errors.map((e) => e?.message).filter(Boolean).join(" ")
      : cartErrorMessage(error, "Could not place the order.");
    return { ok: false, order: null, error: message, status: error?.response?.status };
  }
};
