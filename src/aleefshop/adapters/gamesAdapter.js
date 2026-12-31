import MainApi from "../../api-manage/MainApi";
import { getModuleId } from "helper-functions/getModuleId";
import { toArray } from "../engines/contract";

// Adapter for the Phase C Explore & Win API (/api/v1/customer/games).
// Outcomes are decided on the server; the client only sends a token that
// makes a retried submit return the same result.

export const GAMES_ENDPOINTS = {
  list: "/api/v1/customer/games",
  play: (game) => `/api/v1/customer/games/${game}/play`,
};

export const GAME_KEYS = ["spin", "scratch", "lucky"];

const moduleHeader = () => ({
  headers: { moduleId: String(getModuleId() || "") },
});

export const newPlayToken = () => {
  if (typeof crypto !== "undefined" && crypto.randomUUID) {
    return crypto.randomUUID().replace(/-/g, "");
  }
  return `t${Date.now().toString(36)}${Math.random().toString(36).slice(2, 10)}`;
};

const normalizePrize = (prize) => ({
  key: String(prize?.key || ""),
  label: String(prize?.label || ""),
  type: prize?.type === "points" ? "points" : "none",
  points: Number(prize?.points) || 0,
});

const normalizeGame = (game) => ({
  key: String(game?.key || ""),
  name: String(game?.name || ""),
  description: String(game?.description || ""),
  freePlaysPerDay: Number(game?.free_plays_per_day) || 0,
  playsToday: Number(game?.plays_today) || 0,
  remainingToday: Number(game?.remaining_today) || 0,
  canPlay: game?.can_play === true,
  prizes: toArray(game?.prizes).map(normalizePrize),
  recentWins: toArray(game?.recent_wins).map((win) => ({
    label: String(win?.label || ""),
    points: Number(win?.points) || 0,
    playedAt: win?.played_at || "",
  })),
});

export const normalizePlayResult = (data) => ({
  already: data?.already === true,
  playId: data?.play_id ?? null,
  game: String(data?.game || ""),
  won: data?.won === true,
  prize: {
    key: String(data?.prize?.key || ""),
    label: String(data?.prize?.label || ""),
    type: data?.prize?.type === "points" ? "points" : "none",
    points: Number(data?.prize?.points) || 0,
    index: Number.isInteger(data?.prize?.index) ? data.prize.index : null,
  },
  prizes: toArray(data?.prizes).map(normalizePrize),
  freePlaysPerDay: Number(data?.free_plays_per_day) || 0,
  playsToday: Number(data?.plays_today) || 0,
  remainingToday: Number(data?.remaining_today) || 0,
  canPlay: data?.can_play === true,
});

export const fetchGames = async () => {
  try {
    const { data } = await MainApi.get(GAMES_ENDPOINTS.list, moduleHeader());
    return {
      available: data?.available !== false,
      games: toArray(data?.games).map(normalizeGame),
      failed: false,
      message: data?.message || "",
    };
  } catch (error) {
    const status = error?.response?.status || 0;
    return {
      available: false,
      games: [],
      failed: ![403, 404, 503].includes(status),
      message:
        error?.response?.data?.message ||
        "Explore & Win is not available on this server yet.",
    };
  }
};

export const playGame = async (game, clientToken) => {
  try {
    const { data } = await MainApi.post(
      GAMES_ENDPOINTS.play(game),
      { client_token: clientToken },
      moduleHeader()
    );
    return { ok: true, result: normalizePlayResult(data) };
  } catch (error) {
    return {
      ok: false,
      limit: error?.response?.data?.code === "game_limit",
      message:
        error?.response?.data?.message ||
        "Could not play right now. Please try again.",
    };
  }
};
