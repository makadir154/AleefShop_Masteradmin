// Shared contract for every module engine.
//
// An engine only describes *data shape and capabilities* for one business
// module (grocery, food, ecommerce, ...). Page components read the engine
// through `useModuleEngine()` and never hard-code a module's API field names,
// so a newly integrated module cannot break an existing page: unknown modules
// fall back to the default engine and every normalizer is failure-tolerant.

export const toArray = (value) => (Array.isArray(value) ? value : []);

export const firstNumber = (...values) => {
  for (const value of values) {
    const number = Number(value);
    if (Number.isFinite(number)) return number;
  }
  return 0;
};

export const defaultNormalizeProduct = (item) => {
  if (!item || typeof item !== "object") return null;
  const id = item.id ?? item.product_id ?? item.slug;
  if (id === undefined || id === null) return null;
  return {
    ...item,
    id,
    slug: item.slug || "",
    name: item.name || item.title || "",
    image_full_url: item.image_full_url || item.thumbnail_full_url || "",
    store_name: item.store_name || item.store?.name || item.vendor?.name || "",
    price: firstNumber(item.price, item.unit_price),
    store_discount: item.store_discount ?? 0,
    discount: item.discount ?? 0,
    discount_type: item.discount_type || "percent",
    avg_rating: firstNumber(item.avg_rating, item.rating),
    rating_count: firstNumber(item.rating_count, item.reviews_count),
  };
};

export const defaultNormalizeStore = (item) => {
  if (!item || typeof item !== "object") return null;
  const id = item.id ?? item.slug;
  if (id === undefined || id === null) return null;
  return {
    ...item,
    id,
    slug: item.slug || "",
    name: item.name || item.title || "",
    logo_full_url: item.logo_full_url || item.logo || "",
    avg_rating: firstNumber(item.avg_rating, item.rating),
    rating_count: firstNumber(item.rating_count, item.reviews_count),
    delivery_time: item.delivery_time || item.estimated_delivery_time || "",
  };
};

// Items with variants, add-ons or food options need the option picker before
// they can enter the cart; plain items use the one-tap add-to-cart flow.
export const hasProductOptions = (item) =>
  toArray(item?.variations).length > 0 ||
  toArray(item?.food_variations).length > 0 ||
  toArray(item?.add_ons).length > 0;

// A bad item is dropped instead of crashing the whole rail/page.
export const safeMap = (items, normalize) =>
  toArray(items)
    .map((item) => {
      try {
        return normalize ? normalize(item) : item;
      } catch (error) {
        return null;
      }
    })
    .filter(Boolean);

export const BASE_CAPABILITIES = {
  coupons: true,
  storeCoupons: false,
  loyalty: true,
  wallet: true,
  deals: true,
  variants: false,
  prescription: false,
  toppings: false,
};

export const BASE_HOME_SECTIONS = [
  "banners",
  "modules",
  "categories",
  "popular",
  "reviewed",
  "stores",
];
