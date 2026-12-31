import { useEffect, useRef } from "react";

// Event names a module or integration can subscribe to. A subscriber
// receives a mutable request object and may change it (redirect elsewhere)
// or set request.cancel = true to stop the default action.
export const HOOK_EVENTS = {
  productBeforeOpen: "product:beforeOpen",
  productBeforeAddToCart: "product:beforeAddToCart",
  storeBeforeOpen: "store:beforeOpen",
  storeBeforeFollow: "store:beforeFollow",
  moduleBeforeSelect: "module:beforeSelect",
  searchBeforeSubmit: "search:beforeSubmit",
  accountBeforeTabChange: "account:beforeTabChange",
  accountSectionChange: "account:sectionChange",
  cartBeforeUpdate: "cart:beforeUpdate",
  cartBeforeCoupon: "cart:beforeCoupon",
  checkoutBeforePlace: "checkout:beforePlace",
  gameBeforePlay: "game:beforePlay",
  groupBuyBeforeJoin: "groupBuy:beforeJoin",
  subscribeSaveBeforeChange: "subscribeSave:beforeChange",
  socialBeforePost: "social:beforePost",
  liveBeforeJoin: "live:beforeJoin",
};

const listeners = new Map();

export const addHook = (event, handler) => {
  if (!event || typeof handler !== "function") return () => {};
  if (!listeners.has(event)) listeners.set(event, new Set());
  listeners.get(event).add(handler);
  return () => listeners.get(event)?.delete(handler);
};

const warn = (event, error) => {
  if (process.env.NODE_ENV !== "production") {
    // eslint-disable-next-line no-console
    console.warn(`[aleefshop hook] ${event} handler failed`, error);
  }
};

// Runs every handler for the event. A failing handler is logged and skipped,
// so one broken integration can never stop navigation or break a page.
export const runHook = (event, payload = {}) => {
  const handlers = listeners.get(event);
  if (!handlers || handlers.size === 0) return payload;
  const request = { ...payload };
  for (const handler of [...handlers]) {
    try {
      const result = handler(request);
      if (result && typeof result === "object") Object.assign(request, result);
    } catch (error) {
      warn(event, error);
    }
    if (request.cancel) break;
  }
  return request;
};

// Component-side subscription; the latest handler closure is always used.
export const useHook = (event, handler) => {
  const ref = useRef(handler);
  ref.current = handler;
  useEffect(() => addHook(event, (request) => ref.current?.(request)), [event]);
};
