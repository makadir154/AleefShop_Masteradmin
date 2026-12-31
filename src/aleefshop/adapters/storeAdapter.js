import MainApi from "../../api-manage/MainApi";
import { getModuleId } from "helper-functions/getModuleId";
import { toArray } from "../engines/contract";

// Adapter between the Laravel store/item/coupon endpoints and the new store
// pages. Pages never call the raw endpoints, so a changed endpoint or a new
// module only needs an edit in this file.

export const STORE_LIST_FILTERS = [
  { key: "all", label: "All stores" },
  { key: "popular", label: "Popular" },
  { key: "top-rated", label: "Top rated" },
  { key: "latest", label: "New" },
  { key: "discounted", label: "Offers" },
];

// Curated rails on the home page and navbar each have their own endpoint,
// all returning the same { stores, total_size } shape as the filtered list.
export const STORE_LIST_PRESETS = {
  latest: { path: "/api/v1/stores/latest", params: { type: "all" } },
  popular: { path: "/api/v1/stores/popular", params: { type: "all" } },
  top_offer_near_me: { path: "/api/v1/stores/top-offer-near-me", params: {} },
};

const pinModule = (moduleId) => ({
  headers: { moduleId: String(moduleId || getModuleId() || "") },
});

export const normalizeStore = (raw) => {
  if (!raw || typeof raw !== "object" || raw.id === undefined) return null;
  return {
    id: raw.id,
    name: raw.name || "",
    slug: raw.slug || "",
    logo: raw.logo_full_url || "",
    cover: raw.cover_photo_full_url || "",
    rating: Number(raw.avg_rating) || 0,
    ratingCount:
      Number(raw.rating_count) || Number(raw.reviews_comments_count) || 0,
    deliveryTime: raw.delivery_time || "",
    address: raw.address || "",
    phone: raw.phone || "",
    distance: raw.distance,
    open: raw.open === 1 || raw.open === true,
    isFeatured: Number(raw.featured) === 1,
    freeDelivery: Boolean(raw.free_delivery),
    minimumOrder: Number(raw.minimum_order) || 0,
    moduleId: raw.module_id,
    moduleType: raw.module_type || "",
    zoneId: raw.zone_id,
    totalItems: Number(raw.total_items) || 0,
    announcement:
      raw.announcement === 1 && Boolean(raw.announcement_message)
        ? String(raw.announcement_message)
        : "",
    categories: toArray(raw.category_details).map((cat) => ({
      id: cat.id,
      name: cat.name,
    })),
  };
};

export const fetchStoreList = async ({
  filter = "all",
  preset = null,
  offset = 1,
  limit = 12,
}) => {
  const allowed = STORE_LIST_FILTERS.map((entry) => entry.key);
  const safeFilter = allowed.includes(filter) ? filter : "all";
  const presetEntry = preset ? STORE_LIST_PRESETS[preset] : null;
  const url = presetEntry
    ? `${presetEntry.path}?${new URLSearchParams({
        ...presetEntry.params,
        offset,
        limit,
      })}`
    : `/api/v1/stores/get-stores/${safeFilter}?offset=${offset}&limit=${limit}&store_type=all`;
  try {
    const { data } = await MainApi.get(url);
    return {
      stores: toArray(data?.stores).map(normalizeStore).filter(Boolean),
      totalSize: Number(data?.total_size) || 0,
      failed: false,
    };
  } catch (error) {
    return {
      stores: [],
      totalSize: 0,
      failed: true,
      error:
        error?.response?.data?.errors?.[0]?.message ||
        error?.response?.data?.message ||
        "",
    };
  }
};

export const fetchStoreItems = async ({
  storeId,
  categoryId = 0,
  offset = 1,
  limit = 12,
  moduleId,
}) => {
  if (!storeId) return { items: [], totalSize: 0, failed: false };
  try {
    const { data } = await MainApi.get(
      `/api/v1/items/latest?store_id=${storeId}&category_id=${
        categoryId || 0
      }&offset=${offset}&limit=${limit}&type=all`,
      pinModule(moduleId)
    );
    return {
      items: toArray(data?.products),
      totalSize: Number(data?.total_size) || 0,
      failed: false,
    };
  } catch (error) {
    return { items: [], totalSize: 0, failed: true };
  }
};

// The public coupon endpoint returns every active coupon of the zone; only the
// ones bound to this store (store_wise) are shown on the seller page.
export const fetchStoreCoupons = async ({ storeId, moduleId }) => {
  if (!storeId) return [];
  try {
    const { data } = await MainApi.get("/api/v1/coupon/list", pinModule(moduleId));
    const list = Array.isArray(data) ? data : toArray(data?.coupons);
    return list.filter((coupon) => {
      if (!coupon) return false;
      if (coupon.coupon_type !== "store_wise") return false;
      if (coupon.store?.id !== undefined) return Number(coupon.store.id) === Number(storeId);
      try {
        const bound = JSON.parse(coupon.data || "[]");
        return Array.isArray(bound) && bound.map(Number).includes(Number(storeId));
      } catch (error) {
        return false;
      }
    });
  } catch (error) {
    return [];
  }
};

// Follow is stored on the device until the versioned customer follow API is
// deployed; the storage shape already matches { id, name, slug } for migration.
const FOLLOW_KEY = "aleefshop:followed-stores";

export const getFollowedStores = () => {
  if (typeof window === "undefined") return [];
  try {
    const parsed = JSON.parse(window.localStorage.getItem(FOLLOW_KEY) || "[]");
    return Array.isArray(parsed) ? parsed : [];
  } catch (error) {
    return [];
  }
};

export const isStoreFollowed = (storeId) =>
  getFollowedStores().some((entry) => Number(entry.id) === Number(storeId));

export const toggleStoreFollow = (store) => {
  if (!store?.id || typeof window === "undefined") return false;
  const list = getFollowedStores();
  const exists = list.some((entry) => Number(entry.id) === Number(store.id));
  const next = exists
    ? list.filter((entry) => Number(entry.id) !== Number(store.id))
    : [...list, { id: store.id, name: store.name, slug: store.slug }];
  try {
    window.localStorage.setItem(FOLLOW_KEY, JSON.stringify(next));
  } catch (error) {
    // Storage full or blocked: the button still toggles for this page view.
  }
  return !exists;
};
