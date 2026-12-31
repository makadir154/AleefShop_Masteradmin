import MainApi from "../../api-manage/MainApi";
import { getGuestId, getToken } from "helper-functions/getToken";
import { getModuleId } from "helper-functions/getModuleId";
import { getCurrentModuleType } from "helper-functions/getCurrentModuleType";
import { handleProductValueWithOutDiscount } from "utils/CustomFunctions";

// Adapter between the Laravel cart/coupon/wishlist endpoints and the new
// Cart page. Pages never call the raw endpoints, so a changed endpoint or a
// new module only needs an edit in this file.

const pinModule = (moduleId) => ({
  headers: { moduleId: String(moduleId || getModuleId() || "") },
});

export const cartErrorMessage = (error, fallback = "") =>
  error?.response?.data?.errors?.[0]?.message ||
  error?.response?.data?.message ||
  fallback;

export const ensureCartGuestId = async (moduleId) => {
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

const getSelectedFoodVariations = (variations) => {
  const selected = [];
  variations?.forEach((item, index) => {
    item?.values?.forEach((value, optionIndex) => {
      if (value?.isSelected) {
        selected.push({
          choiceIndex: index,
          isSelected: value?.isSelected,
          label: value?.label,
          optionIndex,
          optionPrice: value?.optionPrice,
        });
      }
    });
  });
  return selected;
};

const getOtherModuleVariation = (itemVariations, selectedVariation) => {
  const selected = [];
  itemVariations?.forEach((item) => {
    selectedVariation?.forEach((sVari) => {
      if (sVari?.type === item?.type) selected.push(item);
    });
  });
  return selected;
};

// Mirrors the normalisation the legacy shell ran on /customer/cart/list rows,
// and keeps the raw cart-row fields the order payload and row actions need.
export const normalizeCartRow = (row) => {
  const item = row?.item || {};
  const moduleType = getCurrentModuleType() || item?.module_type || "";
  const selectedOption =
    moduleType !== "food"
      ? getOtherModuleVariation(item?.variations, row?.variation)
      : [];
  const normalized = { ...item, selectedOption };
  return {
    ...normalized,
    cartItemId: row?.id,
    itemType: row?.item_type,
    rawVariation: Array.isArray(row?.variation) ? row.variation : [],
    quantity: Number(row?.quantity) || 1,
    coin: row?.coin,
    cartPrice: row?.price,
    addOnIds: row?.add_on_ids || [],
    addOnQtys: row?.add_on_qtys || [],
    selectedAddons: item?.addons || [],
    itemBasePrice: item?.price,
    totalPrice: handleProductValueWithOutDiscount(normalized) * (Number(row?.quantity) || 1),
    food_variations: item?.food_variations || [],
    module_type: moduleType,
    stock: item?.stock,
    maximum_cart_quantity: item?.maximum_cart_quantity,
  };
};

export const isItemAvailable = (item) =>
  Number(item?.stock) > 0 || item?.stock === undefined || item?.stock === null;

export const maxItemQuantity = (item) => {
  const limits = [];
  if (item?.stock !== undefined && item?.stock !== null) limits.push(Number(item.stock));
  if (item?.maximum_cart_quantity) limits.push(Number(item.maximum_cart_quantity));
  const finite = limits.filter((n) => Number.isFinite(n) && n >= 0);
  return finite.length ? Math.min(...finite) : undefined;
};

export const fetchCartList = async (moduleId) => {
  const guestId = getToken() ? "" : getGuestId();
  try {
    const { data } = await MainApi.get(
      `/api/v1/customer/cart/list${guestId ? `?guest_id=${guestId}` : ""}`,
      pinModule(moduleId)
    );
    const rows = Array.isArray(data) ? data : [];
    return { ok: true, rows, items: rows.map(normalizeCartRow), error: "" };
  } catch (error) {
    return {
      ok: false,
      rows: [],
      items: [],
      error: cartErrorMessage(error, "Could not load your cart."),
    };
  }
};

// Legacy CartContent sends the unit price multiplied by the new quantity as
// the cart row price; the backend recomputes real totals on order placement.
const variantUnitPrice = (item) => {
  if (item?.module_type === "food") {
    const sum = (item?.food_variations || []).reduce((total, variation) => {
      const picked = (variation?.values || []).filter((v) => v?.isSelected);
      const list = picked.length > 0 ? picked : variation?.values?.[0] ? [variation.values[0]] : [];
      return total + list.reduce((acc, v) => acc + Number(v?.optionPrice || 0), 0);
    }, 0);
    return Number(item?.price || 0) + sum;
  }
  if (item?.selectedOption?.length > 0) {
    return Number(item.selectedOption[0]?.price || item?.price || 0);
  }
  return Number(item?.price || 0);
};

export const updateCartQuantity = async ({ moduleId, item, quantity }) => {
  const guestId = await ensureCartGuestId(moduleId);
  if (!getToken() && !guestId) {
    return { ok: false, error: "Your session expired. Please refresh and try again." };
  }
  try {
    const { data } = await MainApi.post(
      "/api/v1/customer/cart/update",
      {
        guest_id: getToken() ? undefined : guestId,
        cart_id: item.cartItemId,
        model: "Item",
        add_on_ids: item.addOnIds || [],
        add_on_qtys: item.addOnQtys || [],
        item_id: item.id,
        price: variantUnitPrice(item) * quantity,
        quantity,
        variation:
          item.module_type === "food"
            ? (item.food_variations || []).map((variation) => ({
                name: variation.name,
                values: {
                  label: (variation.values?.filter((v) => v?.isSelected).length
                    ? variation.values.filter((v) => v?.isSelected)
                    : [variation.values?.[0]]
                  ).map((v) => v?.label),
                },
              }))
            : item.selectedOption?.length > 0
            ? item.selectedOption
            : [],
      },
      pinModule(moduleId)
    );
    const rows = Array.isArray(data) ? data : [];
    return { ok: true, rows, items: rows.map(normalizeCartRow), error: "" };
  } catch (error) {
    return {
      ok: false,
      error: cartErrorMessage(error, "Could not update quantity."),
    };
  }
};

export const removeCartItem = async ({ moduleId, cartItemId }) => {
  const guestId = await ensureCartGuestId(moduleId);
  try {
    const query = getToken()
      ? `?cart_id=${cartItemId}`
      : `?guest_id=${guestId}&cart_id=${cartItemId}`;
    const { data } = await MainApi.delete(
      `/api/v1/customer/cart/remove-item${query}`,
      pinModule(moduleId)
    );
    const rows = Array.isArray(data) ? data : [];
    return { ok: true, rows, items: rows.map(normalizeCartRow), error: "" };
  } catch (error) {
    return { ok: false, error: cartErrorMessage(error, "Could not remove the item.") };
  }
};

export const clearCart = async (moduleId) => {
  const guestId = await ensureCartGuestId(moduleId);
  try {
    const query = getToken() ? "" : `?guest_id=${guestId}`;
    await MainApi.delete(`/api/v1/customer/cart/remove${query}`, pinModule(moduleId));
    return { ok: true, error: "" };
  } catch (error) {
    return { ok: false, error: cartErrorMessage(error, "Could not clear the cart.") };
  }
};

export const applyCouponCode = async ({ moduleId, code, storeId }) => {
  try {
    const { data } = await MainApi.get(
      `/api/v1/coupon/apply?code=${encodeURIComponent(code)}&store_id=${storeId || 0}`,
      pinModule(moduleId)
    );
    if (!data || typeof data !== "object" || !data?.code) {
      return { ok: false, coupon: null, error: "This coupon is not valid." };
    }
    let zoneId = null;
    try {
      zoneId = JSON.parse(localStorage.getItem("zoneid"));
    } catch (e) {
      zoneId = null;
    }
    return { ok: true, coupon: { ...data, zoneId }, error: "" };
  } catch (error) {
    return {
      ok: false,
      coupon: null,
      error: cartErrorMessage(error, "This coupon is not valid."),
    };
  }
};

// The coupon picked on the Cart page follows the customer into Checkout.
const COUPON_KEY = "aleefshop:applied-coupon";

export const getStoredCoupon = () => {
  if (typeof window === "undefined") return null;
  try {
    const value = JSON.parse(sessionStorage.getItem(COUPON_KEY));
    return value && value.code ? value : null;
  } catch (error) {
    return null;
  }
};

export const storeCoupon = (coupon) => {
  try {
    if (coupon) sessionStorage.setItem(COUPON_KEY, JSON.stringify(coupon));
    else sessionStorage.removeItem(COUPON_KEY);
  } catch (error) {
    // Storage blocked: coupon simply won't follow to checkout.
  }
};

export const addItemToWishlist = async (itemId) => {
  if (!getToken()) return { ok: false, error: "Please sign in to use the wishlist." };
  try {
    await MainApi.post(`/api/v1/customer/wish-list/add?item_id=${itemId}`);
    return { ok: true, error: "" };
  } catch (error) {
    return { ok: false, error: cartErrorMessage(error, "Could not add to wishlist.") };
  }
};

// Save-for-later lives in the browser only; the backend has no such list.
const SAVED_KEY = "aleefshop:saved-for-later";

export const getSavedForLater = () => {
  if (typeof window === "undefined") return [];
  try {
    const list = JSON.parse(localStorage.getItem(SAVED_KEY));
    return Array.isArray(list) ? list : [];
  } catch (error) {
    return [];
  }
};

const writeSaved = (list) => {
  try {
    localStorage.setItem(SAVED_KEY, JSON.stringify(list));
  } catch (error) {
    // Storage full or blocked: keep the in-memory list only.
  }
};

export const saveItemForLater = (item, moduleId) => {
  const snapshot = {
    id: item.id,
    name: item.name,
    slug: item.slug,
    price: item.price,
    image_full_url: item.image_full_url,
    module_id: item.module_id || moduleId,
    module_type: item.module_type,
    store_id: item.store_id,
    store_name: item.store_name,
    savedAt: Date.now(),
  };
  const list = getSavedForLater().filter((entry) => Number(entry.id) !== Number(item.id));
  writeSaved([snapshot, ...list]);
  return snapshot;
};

export const removeSavedItem = (itemId) => {
  const list = getSavedForLater().filter((entry) => Number(entry.id) !== Number(itemId));
  writeSaved(list);
  return list;
};
