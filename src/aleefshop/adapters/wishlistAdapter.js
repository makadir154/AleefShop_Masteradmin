import MainApi from "../../api-manage/MainApi";
import { getModuleId } from "helper-functions/getModuleId";
import {
  defaultNormalizeProduct,
  defaultNormalizeStore,
  safeMap,
  toArray,
} from "../engines/contract";

// Adapter between the versioned Laravel wishlist API
// (/api/v1/customer/wishlist) and the new wishlist page. The legacy
// /api/v1/customer/wish-list endpoints stay in use by the Flutter apps.

export const WISHLIST_ENDPOINTS = {
  list: "/api/v1/customer/wishlist",
  item: (id) => `/api/v1/customer/wishlist/items/${id}`,
  store: (id) => `/api/v1/customer/wishlist/stores/${id}`,
};

const moduleHeader = () => ({
  headers: { moduleId: String(getModuleId() || "") },
});

// 404 = API not deployed yet, 403 = feature disabled, 503 = storage missing.
export const isWishlistUnavailable = (error) =>
  [403, 404, 503].includes(error?.response?.status || 0);

export const fetchWishlist = async () => {
  try {
    const { data } = await MainApi.get(WISHLIST_ENDPOINTS.list, moduleHeader());
    return {
      available: data?.available !== false,
      items: safeMap(data?.items, defaultNormalizeProduct),
      stores: safeMap(data?.stores, defaultNormalizeStore),
      itemIds: toArray(data?.item_ids),
      storeIds: toArray(data?.store_ids),
      unavailable: false,
      failed: false,
    };
  } catch (error) {
    return {
      available: false,
      items: [],
      stores: [],
      itemIds: [],
      storeIds: [],
      unavailable: isWishlistUnavailable(error),
      failed: !isWishlistUnavailable(error),
    };
  }
};

// on=true saves, on=false removes. Both are idempotent on the server.
export const setWishlistEntry = async ({ target, id, on }) => {
  if (!id) return { ok: false, error: "Missing id." };
  const url =
    target === "store" ? WISHLIST_ENDPOINTS.store(id) : WISHLIST_ENDPOINTS.item(id);
  try {
    const { data } = on
      ? await MainApi.post(url, null, moduleHeader())
      : await MainApi.delete(url, moduleHeader());
    return { ok: true, wishlisted: data?.wishlisted !== false };
  } catch (error) {
    if (error?.response?.status === 404) {
      return { ok: false, missingApi: true, error: "Wishlist is not available on this server yet." };
    }
    return {
      ok: false,
      error: error?.response?.data?.message || "Could not update your wishlist.",
    };
  }
};
