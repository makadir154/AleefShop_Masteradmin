import { useEffect, useState } from "react";
import { useQuery, useQueryClient } from "react-query";
import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import toast from "react-hot-toast";
import { getToken } from "helper-functions/getToken";
import { getAmountWithSign } from "helper-functions/CardHelpers";
import { HOOK_EVENTS, runHook } from "../hooks";
import {
  fetchSubscribeSave,
  createSubscription,
  updateSubscription,
  subscriptionAction,
} from "../adapters/subscribeSaveAdapter";

const formatDate = (value, locale) => {
  if (!value) return "";
  const date = new Date(String(value).replace(" ", "T"));
  if (Number.isNaN(date.getTime())) return "";
  return date.toLocaleDateString(locale, { day: "numeric", month: "short", year: "numeric" });
};

const SubscribeSavePage = () => {
  const { t, i18n } = useTranslation();
  const router = useRouter();
  const queryClient = useQueryClient();
  const [signedIn, setSignedIn] = useState(false);
  const [busyKey, setBusyKey] = useState(null);

  useEffect(() => {
    setSignedIn(Boolean(getToken()));
  }, []);

  const query = useQuery(["aleefshop-subscribe-save"], fetchSubscribeSave, {
    enabled: signedIn,
    staleTime: 15000,
    retry: false,
  });
  const data = query.data;
  const subscriptions = data?.subscriptions || [];
  const plans = data?.plans || [];
  const locale = i18n.language || "en";

  const openAuth = () => window.dispatchEvent(new CustomEvent("aleefshop:open-auth"));
  const refresh = () => queryClient.invalidateQueries(["aleefshop-subscribe-save"]);

  const intervalLabel = (plan) => {
    if (!plan) return "";
    if (plan.intervalType === "weekly") return t("Weekly");
    if (plan.intervalType === "biweekly") return t("Every 2 weeks");
    if (plan.intervalType === "custom") return `${t("Every")} ${plan.intervalDays || 30} ${t("days")}`;
    return t("Monthly");
  };

  const statusLabel = (status) => {
    if (status === "paused") return t("Paused");
    if (status === "cancelled") return t("Cancelled");
    if (status === "completed") return t("Completed");
    return t("Active");
  };

  const allowed = (action, fields) => {
    const request = runHook(HOOK_EVENTS.subscribeSaveBeforeChange, { action, ...fields });
    return request.cancel ? null : request;
  };

  const subscribe = async (plan) => {
    if (!allowed("create", { planId: plan.id })) return;
    setBusyKey(`plan-${plan.id}`);
    const result = await createSubscription({ planId: plan.id, quantity: 1, deliverySlot: plan.deliverySlot });
    setBusyKey(null);
    if (!result.ok) {
      toast.error(result.message || t("Could not start this subscription. Please try again."));
      refresh();
      return;
    }
    toast.success(t("Subscription started"));
    refresh();
  };

  const setQuantity = async (sub, quantity) => {
    if (quantity < 1 || quantity > 20) return;
    if (!allowed("quantity", { subscriptionId: sub.id, quantity })) return;
    setBusyKey(`qty-${sub.id}`);
    const result = await updateSubscription(sub.id, { quantity });
    setBusyKey(null);
    if (!result.ok) {
      toast.error(result.message || t("Could not update quantity."));
    }
    refresh();
  };

  const runAction = async (sub, action) => {
    if (!allowed(action, { subscriptionId: sub.id })) return;
    if (action === "cancel" && typeof window !== "undefined" && !window.confirm(t("Cancel this subscription?"))) return;
    setBusyKey(`act-${sub.id}`);
    const result = await subscriptionAction(sub.id, action);
    setBusyKey(null);
    if (!result.ok) {
      toast.error(result.message || t("Could not update this subscription."));
    } else {
      toast.success(
        action === "pause"
          ? t("Subscription paused")
          : action === "resume"
          ? t("Subscription resumed")
          : action === "skip"
          ? t("Next delivery skipped")
          : t("Subscription cancelled")
      );
    }
    refresh();
  };

  const openProduct = (product) => {
    if (!product) return;
    router.push({
      pathname: "/product/[id]",
      query: { id: `${product.slug || product.id}`, module_id: `${product.moduleId || ""}` },
    });
  };

  const renderPlan = (plan) => {
    const busy = busyKey === `plan-${plan.id}`;
    const price = plan.product?.price;
    const perDelivery = price != null ? price * (1 - plan.discountPercent / 100) : null;
    return (
      <article key={plan.id} className="as-sub-plan">
        <div className="as-sub-plan-top">
          {plan.product?.image ? (
            <img src={plan.product.image} alt={plan.product.name} loading="lazy" />
          ) : (
            <span className="as-sub-glyph" aria-hidden="true">
              <svg viewBox="0 0 24 24" focusable="false">
                <path d="M4 9a8 8 0 0114-4l2 2M20 15a8 8 0 01-14 4l-2-2" />
                <path d="M20 3v4h-4M4 21v-4h4" />
              </svg>
            </span>
          )}
          <div className="as-sub-plan-info">
            <h3>{plan.product?.name || plan.name}</h3>
            <p className="as-sub-plan-meta">
              {plan.name} · {intervalLabel(plan)}
              {plan.maxCycles ? ` · ${plan.maxCycles} ${t("deliveries")}` : ""}
            </p>
            {plan.deliverySlot ? <p className="as-sub-plan-meta">{t("Delivery slot")}: {plan.deliverySlot}</p> : null}
          </div>
        </div>
        <div className="as-sub-plan-bottom">
          <p className="as-sub-price">
            {perDelivery != null ? <strong>{getAmountWithSign(perDelivery)}</strong> : null}
            {price != null && plan.discountPercent > 0 ? <s>{getAmountWithSign(price)}</s> : null}
            {plan.discountPercent > 0 ? (
              <span className="as-pill as-sub-save">{t("Save")} {plan.discountPercent}%</span>
            ) : null}
          </p>
          <div className="as-sub-actions">
            <button type="button" className="as-btn as-btn-primary" disabled={busy} onClick={() => subscribe(plan)}>
              {busy ? t("Starting…") : t("Subscribe")}
            </button>
            {plan.product ? (
              <button type="button" className="as-btn" onClick={() => openProduct(plan.product)}>
                {t("View product")}
              </button>
            ) : null}
          </div>
        </div>
      </article>
    );
  };

  const renderSubscription = (sub) => {
    const busy = busyKey === `act-${sub.id}` || busyKey === `qty-${sub.id}`;
    const editable = sub.status === "active" || sub.status === "paused";
    const next = formatDate(sub.nextRunAt, locale);
    return (
      <article key={sub.id} className="as-sub-card">
        <div className="as-sub-card-head">
          <div className="as-sub-plan-info">
            <h3>{sub.product?.name || t("Product")}</h3>
            <p className="as-sub-plan-meta">
              {sub.plan?.name || ""}
              {sub.plan ? ` · ${intervalLabel(sub.plan)}` : ""}
            </p>
          </div>
          <span className={`as-pill as-sub-status as-sub-status-${sub.status}`}>{statusLabel(sub.status)}</span>
        </div>

        <dl className="as-sub-facts">
          <div>
            <dt>{sub.status === "paused" ? t("Next delivery (paused)") : t("Next delivery")}</dt>
            <dd>{sub.status === "active" ? (next || "—") : "—"}</dd>
          </div>
          <div>
            <dt>{t("Per delivery")}</dt>
            <dd>
              {sub.discountedUnit != null ? getAmountWithSign(sub.discountedUnit * sub.quantity) : "—"}
              {sub.discountPercent > 0 ? <small> ({t("Save")} {sub.discountPercent}%)</small> : null}
            </dd>
          </div>
          <div>
            <dt>{t("Delivery slot")}</dt>
            <dd>{sub.deliverySlot || "—"}</dd>
          </div>
        </dl>

        {editable ? (
          <div className="as-sub-qty" role="group" aria-label={t("Quantity")}>
            <span>{t("Quantity")}</span>
            <button
              type="button"
              className="as-sub-step"
              aria-label={t("Decrease quantity")}
              disabled={busy || sub.quantity <= 1}
              onClick={() => setQuantity(sub, sub.quantity - 1)}
            >
              −
            </button>
            <strong aria-live="polite">{sub.quantity}</strong>
            <button
              type="button"
              className="as-sub-step"
              aria-label={t("Increase quantity")}
              disabled={busy || sub.quantity >= 20}
              onClick={() => setQuantity(sub, sub.quantity + 1)}
            >
              +
            </button>
          </div>
        ) : null}

        <div className="as-sub-actions">
          {sub.status === "active" ? (
            <>
              <button type="button" className="as-btn" disabled={busy} onClick={() => runAction(sub, "skip")}>
                {t("Skip next delivery")}
              </button>
              <button type="button" className="as-btn" disabled={busy} onClick={() => runAction(sub, "pause")}>
                {t("Pause")}
              </button>
            </>
          ) : null}
          {sub.status === "paused" ? (
            <button type="button" className="as-btn as-btn-primary" disabled={busy} onClick={() => runAction(sub, "resume")}>
              {t("Resume")}
            </button>
          ) : null}
          {editable ? (
            <button type="button" className="as-btn as-sub-danger" disabled={busy} onClick={() => runAction(sub, "cancel")}>
              {t("Cancel")}
            </button>
          ) : null}
          {sub.product ? (
            <button type="button" className="as-btn" onClick={() => openProduct(sub.product)}>
              {t("View product")}
            </button>
          ) : null}
        </div>
      </article>
    );
  };

  return (
    <div className="aleef">
      <div className="as-wrap as-sub">
        <header className="as-sub-head">
          <h1>{t("Subscribe & Save")}</h1>
          <p>{t("Get your everyday products delivered on a schedule, at a lower subscription price.")}</p>
        </header>

        {!signedIn ? (
          <div className="as-empty">
            <p>{t("Sign in to manage your subscriptions and see available plans.")}</p>
            <button type="button" className="as-btn as-btn-primary" onClick={openAuth}>
              {t("Sign in")}
            </button>
          </div>
        ) : query.isLoading ? (
          <div className="as-sub-list">
            <span className="as-skel as-sub-skel" />
            <span className="as-skel as-sub-skel" />
          </div>
        ) : query.isError ? (
          <div className="as-empty">
            <p>{t("Could not load subscriptions. Please try again.")}</p>
            <button type="button" className="as-btn as-btn-primary" onClick={() => query.refetch()}>
              {t("Retry")}
            </button>
          </div>
        ) : !data?.available ? (
          <div className="as-empty">
            <p>{t("Subscribe & Save is not available on this server yet.")}</p>
          </div>
        ) : (
          <>
            <section className="as-sub-section">
              <h2>{t("My subscriptions")}</h2>
              {subscriptions.length === 0 ? (
                <div className="as-empty">
                  <p>{t("You have no subscriptions yet. Pick a plan below to start.")}</p>
                </div>
              ) : (
                <div className="as-sub-list">{subscriptions.map(renderSubscription)}</div>
              )}
            </section>
            <section className="as-sub-section">
              <h2>{t("Available plans")}</h2>
              {plans.length === 0 ? (
                <div className="as-empty">
                  <p>{t("No subscription plans are available right now.")}</p>
                </div>
              ) : (
                <div className="as-sub-list">{plans.map(renderPlan)}</div>
              )}
            </section>
          </>
        )}
      </div>
    </div>
  );
};

export default SubscribeSavePage;
