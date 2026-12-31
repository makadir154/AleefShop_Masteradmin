import MainApi from "../../api-manage/MainApi";
import { getModuleId } from "helper-functions/getModuleId";

// Phase C Group Buy - versioned customer API. Unavailable servers answer 403/404/503.
export const GROUP_BUY_ENDPOINTS = {
  list: "/api/v1/customer/group-buy",
  group: (id) => `/api/v1/customer/group-buy/${id}`,
  join: (id) => `/api/v1/customer/group-buy/${id}/join`,
};

const moduleHeader = () => ({
  headers: { moduleId: String(getModuleId() || "") },
});

const statusOf = (error) => error?.response?.status;

export const isGroupBuyUnavailable = (error) => [403, 404, 503].includes(statusOf(error));

export const normalizeGroup = (raw) => {
  const joined = Number(raw?.joined_count ?? 0);
  const cap = raw?.max_participants == null ? null : Number(raw.max_participants);
  return {
    id: Number(raw?.id),
    title: raw?.title || "",
    description: raw?.description || "",
    productId: raw?.product_id != null ? Number(raw.product_id) : null,
    groupPrice: raw?.group_price != null ? Number(raw.group_price) : null,
    regularPrice: raw?.regular_price != null ? Number(raw.regular_price) : null,
    minParticipants: Number(raw?.min_participants ?? 2),
    maxParticipants: cap,
    joinedCount: joined,
    seatsLeft: cap != null ? Math.max(0, cap - joined) : null,
    endsAt: raw?.ends_at || null,
    status: raw?.status || "active",
    joined: Boolean(raw?.joined),
    myQuantity: Number(raw?.my_quantity ?? 0),
    product: raw?.product
      ? {
          id: Number(raw.product.id),
          name: raw.product.name || "",
          slug: raw.product.slug || null,
          price: Number(raw.product.price ?? 0),
          image: raw.product.image || null,
          storeId: Number(raw.product.store_id ?? 0),
          moduleId: Number(raw.product.module_id ?? 0) || null,
        }
      : null,
  };
};

const normalizeList = (data) => ({
  available: Boolean(data?.available),
  groups: (data?.groups || []).map(normalizeGroup),
});

export const fetchGroupBuys = async () => {
  try {
    const { data } = await MainApi.get(GROUP_BUY_ENDPOINTS.list, moduleHeader());
    return normalizeList(data);
  } catch (error) {
    if (isGroupBuyUnavailable(error)) {
      return { available: false, groups: [] };
    }
    throw error;
  }
};

// Returns { ok, group } or { ok:false, code, message }.
export const joinGroupBuy = async (id, quantity = 1) => {
  try {
    const { data } = await MainApi.post(
      GROUP_BUY_ENDPOINTS.join(id),
      { quantity },
      moduleHeader()
    );
    const raw = data?.group ?? data;
    return { ok: true, group: raw?.id ? normalizeGroup(raw) : null };
  } catch (error) {
    const code = error?.response?.data?.code || null;
    return {
      ok: false,
      code,
      message: error?.response?.data?.message || "",
    };
  }
};

export const leaveGroupBuy = async (id) => {
  try {
    const { data } = await MainApi.delete(GROUP_BUY_ENDPOINTS.join(id), moduleHeader());
    const raw = data?.group ?? data;
    return { ok: true, group: raw?.id ? normalizeGroup(raw) : null };
  } catch (error) {
    return { ok: false, code: error?.response?.data?.code || null, message: error?.response?.data?.message || "" };
  }
};
