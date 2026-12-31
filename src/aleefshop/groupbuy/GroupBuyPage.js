import { useEffect, useState } from "react";
import { useQuery, useQueryClient } from "react-query";
import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import toast from "react-hot-toast";
import { getToken } from "helper-functions/getToken";
import { getAmountWithSign } from "helper-functions/CardHelpers";
import { HOOK_EVENTS, runHook } from "../hooks";
import { fetchGroupBuys, joinGroupBuy, leaveGroupBuy } from "../adapters/groupBuyAdapter";

const formatEnds = (value, locale) => {
  if (!value) return "";
  const date = new Date(String(value).replace(" ", "T"));
  if (Number.isNaN(date.getTime())) return "";
  return date.toLocaleDateString(locale, { day: "numeric", month: "short" });
};

const GroupBuyPage = () => {
  const { t, i18n } = useTranslation();
  const router = useRouter();
  const queryClient = useQueryClient();
  const [signedIn, setSignedIn] = useState(false);
  const [busyId, setBusyId] = useState(null);

  useEffect(() => {
    setSignedIn(Boolean(getToken()));
  }, []);

  const query = useQuery(["aleefshop-group-buy"], fetchGroupBuys, {
    enabled: signedIn,
    staleTime: 15000,
    retry: false,
  });

  const data = query.data;
  const groups = data?.groups || [];
  const openAuth = () => window.dispatchEvent(new CustomEvent("aleefshop:open-auth"));

  const join = async (group) => {
    const request = runHook(HOOK_EVENTS.groupBuyBeforeJoin, { groupId: group.id, quantity: 1 });
    if (request.cancel) return;
    setBusyId(group.id);
    const result = await joinGroupBuy(group.id, request.quantity || 1);
    setBusyId(null);
    if (!result.ok) {
      toast.error(
        result.code === "group_full"
          ? t("This group is full.")
          : result.code === "group_closed"
          ? t("This group is no longer open.")
          : result.message || t("Could not join this group. Please try again.")
      );
      queryClient.invalidateQueries(["aleefshop-group-buy"]);
      return;
    }
    toast.success(t("You joined the group"));
    queryClient.invalidateQueries(["aleefshop-group-buy"]);
  };

  const leave = async (group) => {
    setBusyId(group.id);
    const result = await leaveGroupBuy(group.id);
    setBusyId(null);
    if (!result.ok) {
      toast.error(result.message || t("Could not leave this group. Please try again."));
      queryClient.invalidateQueries(["aleefshop-group-buy"]);
      return;
    }
    toast.success(t("You left the group"));
    queryClient.invalidateQueries(["aleefshop-group-buy"]);
  };

  const openProduct = (product) => {
    if (!product) return;
    router.push({
      pathname: "/product/[id]",
      query: {
        id: `${product.slug || product.id}`,
        module_id: `${product.moduleId || ""}`,
      },
    });
  };

  const renderCard = (group) => {
    const target = group.maxParticipants || group.minParticipants;
    const progress = target > 0 ? Math.min(100, Math.round((group.joinedCount / target) * 100)) : 0;
    const ends = formatEnds(group.endsAt, i18n.language || "en");
    const busy = busyId === group.id;
    const product = group.product;

    return (
      <article key={group.id} className="as-gb-card">
        <div className="as-gb-media">
          {product?.image ? (
            <img src={product.image} alt={product.name} loading="lazy" />
          ) : (
            <span className="as-gb-glyph" aria-hidden="true">
              <svg viewBox="0 0 24 24" focusable="false">
                <circle cx="9" cy="8" r="3" />
                <circle cx="17" cy="9" r="2.4" />
                <path d="M3 19c0-3 2.7-5 6-5s6 2 6 5M15.5 14.3c2.6.3 4.5 2 4.5 4.7" />
              </svg>
            </span>
          )}
        </div>
        <div className="as-gb-body">
          <h2>{group.title}</h2>
          {group.description ? <p className="as-gb-desc">{group.description}</p> : null}

          <p className="as-gb-price">
            {group.groupPrice != null ? (
              <strong>{getAmountWithSign(group.groupPrice)}</strong>
            ) : (
              <strong>{t("Shared group price")}</strong>
            )}
            {group.regularPrice != null && group.groupPrice != null &&
            group.regularPrice > group.groupPrice ? (
              <s>{getAmountWithSign(group.regularPrice)}</s>
            ) : null}
          </p>

          <div
            className="as-gb-progress"
            role="progressbar"
            aria-valuenow={progress}
            aria-valuemin={0}
            aria-valuemax={100}
            aria-label={t("Members joined")}
          >
            <span style={{ width: `${progress}%` }} />
          </div>
          <p className="as-gb-meta">
            {group.maxParticipants
              ? `${group.joinedCount} / ${group.maxParticipants} ${t("buyers joined")}`
              : `${group.joinedCount} ${t("buyers joined")} · ${t("min")} ${group.minParticipants}`}
            {ends ? ` · ${t("Ends")} ${ends}` : ""}
          </p>

          <div className="as-gb-actions">
            {group.joined ? (
              <>
                <span className="as-pill as-gb-joined">{t("You joined")}</span>
                {group.status === "active" ? (
                  <button
                    type="button"
                    className="as-btn"
                    disabled={busy}
                    onClick={() => leave(group)}
                  >
                    {t("Leave")}
                  </button>
                ) : null}
              </>
            ) : group.status === "filled" ? (
              <span className="as-pill">{t("Group full")}</span>
            ) : (
              <button
                type="button"
                className="as-btn as-btn-primary"
                disabled={busy}
                onClick={() => join(group)}
              >
                {busy ? t("Joining…") : t("Join Group Buy")}
              </button>
            )}
            {product ? (
              <button type="button" className="as-btn" onClick={() => openProduct(product)}>
                {t("View product")}
              </button>
            ) : null}
          </div>
        </div>
      </article>
    );
  };

  return (
    <div className="aleef">
      <div className="as-wrap as-gb">
        <header className="as-gb-head">
          <h1>{t("Group Buy")}</h1>
          <p>{t("Join buyers in your zone for a lower shared price.")}</p>
        </header>

        {!signedIn ? (
          <div className="as-empty">
            <p>{t("Sign in to see group buys in your zone and join a group.")}</p>
            <button type="button" className="as-btn as-btn-primary" onClick={openAuth}>
              {t("Sign in")}
            </button>
          </div>
        ) : query.isLoading ? (
          <div className="as-gb-grid">
            {[0, 1].map((n) => (
              <span key={n} className="as-skel as-gb-skel" />
            ))}
          </div>
        ) : query.isError ? (
          <div className="as-empty">
            <p>{t("Could not load group buys. Please try again.")}</p>
            <button type="button" className="as-btn as-btn-primary" onClick={() => query.refetch()}>
              {t("Retry")}
            </button>
          </div>
        ) : !data?.available ? (
          <div className="as-empty">
            <p>{t("Group Buy is not available on this server yet.")}</p>
          </div>
        ) : groups.length === 0 ? (
          <div className="as-empty">
            <p>{t("No open group buys right now. Please check back soon.")}</p>
          </div>
        ) : (
          <div className="as-gb-grid">{groups.map(renderCard)}</div>
        )}
      </div>
    </div>
  );
};

export default GroupBuyPage;
