import MainApi from "../../api-manage/MainApi";
import { getModuleId } from "helper-functions/getModuleId";
import { toArray } from "../engines/contract";

// Adapter for the Phase C Subscribe & Save API (/api/v1/customer/subscribe-save).
// Renewals are charged by the backend; the client only manages the schedule.

export const SUBSCRIBE_ENDPOINTS = {
  list: "/api/v1/customer/subscribe-save",
  item: (id) => `/api/v1/customer/subscribe-save/${id}`,
  action: (id, action) => `/api/v1/customer/subscribe-save/${id}/${action}`,
};

const moduleHeader = () => ({
  headers: { moduleId: String(getModuleId() || "") },
});

export const isSubscribeUnavailable = (error) => {
  const status = error?.response?.status;
  return status === 403 || status === 404 || status === 503;
};

const normalizeProduct = (raw) => {
  if (!raw) return null;
  return {
    id: Number(raw.id) || 0,
    name: String(raw.name || ""),
    slug: raw.slug || null,
    price: Number(raw.price) || 0,
    image: raw.image || null,
    storeId: Number(raw.store_id ?? raw.storeId ?? 0),
    moduleId: Number(raw.module_id ?? raw.moduleId ?? 0) || null,
  };
};

export const normalizePlan = (raw) => ({
  id: Number(raw?.id) || 0,
  name: String(raw?.name || ""),
  productId: Number(raw?.product_id ?? raw?.productId) || 0,
  storeId: Number(raw?.store_id ?? raw?.storeId ?? 0) || null,
  intervalType: String(raw?.interval_type || raw?.intervalType || "monthly"),
  intervalDays: raw?.interval_days ?? raw?.intervalDays ?? null,
  discountPercent: Number(raw?.discount_percent ?? raw?.discountPercent) || 0,
  deliverySlot: raw?.delivery_slot ?? raw?.deliverySlot ?? null,
  maxCycles: raw?.max_cycles ?? raw?.maxCycles ?? null,
  product: normalizeProduct(raw?.product),
});

export const normalizeSubscription = (raw) => {
  const pricing = raw?.pricing || {};
  return {
    id: Number(raw?.id) || 0,
    planId: Number(raw?.plan_id ?? raw?.planId) || 0,
    status: String(raw?.status || "active"),
    quantity: Number(raw?.quantity) || 1,
    deliverySlot: raw?.delivery_slot ?? raw?.deliverySlot ?? null,
    nextRunAt: raw?.next_run_at ?? raw?.nextRunAt ?? null,
    cyclesDone: Number(raw?.cycles_done ?? raw?.cyclesDone) || 0,
    createdAt: raw?.created_at ?? raw?.createdAt ?? null,
    plan: raw?.plan ? normalizePlan(raw.plan) : null,
    product: normalizeProduct(raw?.product),
    unitPrice: pricing.unit_price != null ? Number(pricing.unit_price) : null,
    discountPercent: Number(pricing.discount_percent) || 0,
    discountedUnit: pricing.discounted_unit != null ? Number(pricing.discounted_unit) : null,
    history: toArray(raw?.history).map((h) => ({
      event: String(h?.event || ""),
      note: h?.note || null,
      at: h?.at || null,
    })),
  };
};

// Returns { available, subscriptions, plans } or { available:false }.
export const fetchSubscribeSave = async () => {
  try {
    const { data } = await MainApi.get(SUBSCRIBE_ENDPOINTS.list, moduleHeader());
    if (data?.available === false) return { available: false, subscriptions: [], plans: [] };
    const raw = data?.subscriptions ?? data?.data?.subscriptions ?? data?.data ?? data;
    const plans = data?.plans ?? [];
    return {
      available: true,
      subscriptions: toArray(raw).map(normalizeSubscription),
      plans: toArray(plans).map(normalizePlan),
    };
  } catch (error) {
    if (isSubscribeUnavailable(error)) return { available: false, subscriptions: [], plans: [] };
    throw error;
  }
};

export const createSubscription = async ({ planId, quantity = 1, deliverySlot = null }) => {
  try {
    const { data } = await MainApi.post(
      SUBSCRIBE_ENDPOINTS.list,
      { plan_id: planId, quantity, delivery_slot: deliverySlot },
      moduleHeader()
    );
    return { ok: true, subscription: data?.subscription ? normalizeSubscription(data.subscription) : null };
  } catch (error) {
    return { ok: false, code: error?.response?.data?.code || null, message: error?.response?.data?.message || "" };
  }
};

export const updateSubscription = async (id, patch) => {
  const body = {};
  if (patch.quantity != null) body.quantity = patch.quantity;
  if (patch.deliverySlot !== undefined) body.delivery_slot = patch.deliverySlot;
  try {
    const { data } = await MainApi.patch(SUBSCRIBE_ENDPOINTS.item(id), body, moduleHeader());
    return { ok: true, subscription: data?.subscription ? normalizeSubscription(data.subscription) : null };
  } catch (error) {
    return { ok: false, code: error?.response?.data?.code || null, message: error?.response?.data?.message || "" };
  }
};

export const subscriptionAction = async (id, action) => {
  try {
    const { data } = await MainApi.post(SUBSCRIBE_ENDPOINTS.action(id, action), {}, moduleHeader());
    return { ok: true, subscription: data?.subscription ? normalizeSubscription(data.subscription) : null };
  } catch (error) {
    return { ok: false, code: error?.response?.data?.code || null, message: error?.response?.data?.message || "" };
  }
};
