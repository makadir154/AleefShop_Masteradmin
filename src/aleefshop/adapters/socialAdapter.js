import MainApi from "../../api-manage/MainApi";
import { getModuleId } from "helper-functions/getModuleId";
import { toArray } from "../engines/contract";

// Adapter for the Phase C Social feed and Live Shopping APIs
// (/api/v1/customer/social and /api/v1/customer/live).

export const SOCIAL_ENDPOINTS = {
  feed: (tab) => `/api/v1/customer/social?tab=${encodeURIComponent(tab)}`,
  post: "/api/v1/customer/social",
  comments: (id) => `/api/v1/customer/social/${id}/comments`,
  like: (id) => `/api/v1/customer/social/${id}/like`,
  save: (id) => `/api/v1/customer/social/${id}/save`,
  lives: "/api/v1/customer/live",
  joinLive: (id) => `/api/v1/customer/live/${id}/join`,
};

const moduleHeader = () => ({
  headers: { moduleId: String(getModuleId() || "") },
});

export const isSocialUnavailable = (error) => {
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

const normalizeAuthor = (raw) => {
  if (!raw) return null;
  return { id: Number(raw.id) || 0, name: String(raw.name || "Customer"), image: raw.image || null };
};

export const normalizePost = (raw) => ({
  id: Number(raw?.id) || 0,
  type: String(raw?.type || "post"),
  body: raw?.body || "",
  mediaUrl: raw?.media_url ?? raw?.mediaUrl ?? null,
  productId: raw?.product_id ?? raw?.productId ?? null,
  createdAt: raw?.created_at ?? raw?.createdAt ?? null,
  likesCount: Number(raw?.likes_count ?? raw?.likesCount) || 0,
  commentsCount: Number(raw?.comments_count ?? raw?.commentsCount) || 0,
  savesCount: Number(raw?.saves_count ?? raw?.savesCount) || 0,
  liked: Boolean(raw?.liked),
  saved: Boolean(raw?.saved),
  mine: Boolean(raw?.mine),
  author: normalizeAuthor(raw?.author),
  product: normalizeProduct(raw?.product),
});

export const normalizeRoom = (raw) => ({
  id: Number(raw?.id) || 0,
  title: String(raw?.title || ""),
  description: raw?.description || "",
  coverImage: raw?.cover_image ?? raw?.coverImage ?? null,
  status: String(raw?.status || "scheduled"),
  viewerCount: Number(raw?.viewer_count ?? raw?.viewerCount) || 0,
  startsAt: raw?.starts_at ?? raw?.startsAt ?? null,
  host: normalizeAuthor(raw?.host),
  product: normalizeProduct(raw?.product),
});

export const fetchFeed = async (tab) => {
  try {
    const { data } = await MainApi.get(SOCIAL_ENDPOINTS.feed(tab), moduleHeader());
    if (data?.available === false) return { available: false, posts: [] };
    const raw = data?.posts ?? data?.data?.posts ?? data?.data ?? data;
    return { available: true, posts: toArray(raw).map(normalizePost) };
  } catch (error) {
    if (isSocialUnavailable(error)) return { available: false, posts: [] };
    throw error;
  }
};

export const createPost = async ({ type = "post", body }) => {
  try {
    const { data } = await MainApi.post(SOCIAL_ENDPOINTS.post, { type, body }, moduleHeader());
    return { ok: true, post: data?.post ? normalizePost(data.post) : null };
  } catch (error) {
    return { ok: false, message: error?.response?.data?.message || "" };
  }
};

export const setPostLike = async (id, like) => {
  try {
    const { data } = like
      ? await MainApi.post(SOCIAL_ENDPOINTS.like(id), {}, moduleHeader())
      : await MainApi.delete(SOCIAL_ENDPOINTS.like(id), moduleHeader());
    return { ok: true, post: data?.post ? normalizePost(data.post) : null };
  } catch (error) {
    return { ok: false, message: error?.response?.data?.message || "" };
  }
};

export const setPostSave = async (id, save) => {
  try {
    const { data } = save
      ? await MainApi.post(SOCIAL_ENDPOINTS.save(id), {}, moduleHeader())
      : await MainApi.delete(SOCIAL_ENDPOINTS.save(id), moduleHeader());
    return { ok: true, post: data?.post ? normalizePost(data.post) : null };
  } catch (error) {
    return { ok: false, message: error?.response?.data?.message || "" };
  }
};

export const fetchComments = async (postId) => {
  try {
    const { data } = await MainApi.get(SOCIAL_ENDPOINTS.comments(postId), moduleHeader());
    return toArray(data?.comments).map((c) => ({
      id: Number(c?.id) || 0,
      body: String(c?.body || ""),
      createdAt: c?.created_at ?? null,
      author: normalizeAuthor(c?.author),
    }));
  } catch (error) {
    return null;
  }
};

export const addPostComment = async (postId, body) => {
  try {
    const { data } = await MainApi.post(SOCIAL_ENDPOINTS.comments(postId), { body }, moduleHeader());
    return {
      ok: true,
      comments: toArray(data?.comments).map((c) => ({
        id: Number(c?.id) || 0,
        body: String(c?.body || ""),
        createdAt: c?.created_at ?? null,
        author: normalizeAuthor(c?.author),
      })),
    };
  } catch (error) {
    return { ok: false, message: error?.response?.data?.message || "" };
  }
};

export const fetchLives = async () => {
  try {
    const { data } = await MainApi.get(SOCIAL_ENDPOINTS.lives, moduleHeader());
    if (data?.available === false) return { available: false, rooms: [] };
    const raw = data?.rooms ?? data?.data?.rooms ?? data?.data ?? data;
    return { available: true, rooms: toArray(raw).map(normalizeRoom) };
  } catch (error) {
    if (isSocialUnavailable(error)) return { available: false, rooms: [] };
    throw error;
  }
};

export const joinLiveRoom = async (id) => {
  try {
    const { data } = await MainApi.post(SOCIAL_ENDPOINTS.joinLive(id), {}, moduleHeader());
    return { ok: true, room: data?.room ? normalizeRoom(data.room) : null };
  } catch (error) {
    return { ok: false, message: error?.response?.data?.message || "", code: error?.response?.data?.code || null };
  }
};
