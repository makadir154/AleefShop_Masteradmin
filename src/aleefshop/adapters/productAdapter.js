import MainApi from "../../api-manage/MainApi";
import { getGuestId, getToken } from "helper-functions/getToken";
import { getModuleId } from "helper-functions/getModuleId";
import { defaultNormalizeProduct, toArray } from "../engines/contract";

// Adapter between the Laravel item endpoints and the module engines. Pages
// never call the raw endpoints: a changed or new module only needs its engine
// entry and, if its field names differ, its normalizer.

const pinModule = (moduleId) => ({
  headers: { moduleId: String(moduleId || getModuleId() || "") },
});

const isFullUrl = (value) =>
  typeof value === "string" && /^https?:\/\//i.test(value);

export const normalizeProductDetails = (raw, engine) => {
  if (!raw || typeof raw !== "object" || raw.id === undefined) return null;
  const normalize = engine?.normalizeProduct || defaultNormalizeProduct;
  let base;
  try {
    base = normalize(raw) || raw;
  } catch (error) {
    base = raw;
  }
  const gallery = [
    base.image_full_url,
    ...toArray(raw.images).map((img) =>
      typeof img === "string"
        ? img
        : img?.image_full_url || img?.full_url || img?.url
    ),
  ].filter(isFullUrl);
  return {
    ...base,
    module_id: base.module_id ?? raw.module_id,
    module_type: raw.module_type || base.module_type || "",
    images: [...new Set(gallery)],
    store_details: raw.store_details || null,
  };
};

export const fetchProductDetails = async ({ id, moduleId }) => {
  if (!id) return null;
  try {
    const { data } = await MainApi.get(`/api/v1/items/details/${id}`, {
      ...pinModule(moduleId),
    });
    return data && typeof data === "object" && data.id !== undefined
      ? data
      : null;
  } catch (error) {
    return null;
  }
};

export const fetchRelatedStoreItems = async ({
  itemId,
  moduleId,
  limit = 8,
}) => {
  if (!itemId) return [];
  try {
    const { data } = await MainApi.get(
      `/api/v1/items/related-store-items/${itemId}?offset=1&limit=${limit}`,
      pinModule(moduleId)
    );
    return toArray(data);
  } catch (error) {
    return [];
  }
};

// The cart row belongs to the module that owns the item, so the add request
// is pinned to that module even when another module is selected in the header.
const ensureGuestId = async (moduleId) => {
  const existing = getGuestId();
  if (existing || getToken()) return existing;
  try {
    const { data } = await MainApi.post("/api/v1/auth/guest/request", null, {
      ...pinModule(moduleId),
    });
    if (data?.guest_id) {
      localStorage.setItem("guest_id", data.guest_id);
      return data.guest_id;
    }
  } catch (error) {
    // Falls through; the cart endpoint then reports what is missing.
  }
  return existing;
};

const cartErrorMessage = (error, fallback) => {
  const errors = error?.response?.data?.errors;
  if (Array.isArray(errors) && errors[0]?.message) return errors[0].message;
  return fallback;
};

export const addProductToCart = async ({ item, quantity, moduleId }) => {
  if (!item || item.id === undefined) {
    return { ok: false, error: "Product is not available", code: "invalid" };
  }
  const targetModule = moduleId || item.module_id;
  const guestId = await ensureGuestId(targetModule);
  try {
    const { data } = await MainApi.post(
      "/api/v1/customer/cart/add",
      {
        guest_id: guestId,
        model: "Item",
        add_on_ids: [],
        add_on_qtys: [],
        item_id: item.id,
        price: item.price,
        quantity,
        variation: [],
      },
      pinModule(targetModule)
    );
    return { ok: true, carts: toArray(data) };
  } catch (error) {
    const errors = error?.response?.data?.errors;
    return {
      ok: false,
      code: Array.isArray(errors) ? errors[0]?.code : "failed",
      error: cartErrorMessage(error, "Could not add the item to the cart"),
    };
  }
};
