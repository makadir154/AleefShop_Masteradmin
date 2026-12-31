import { useEffect, useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import toast from "react-hot-toast";
import {
  getAmountWithSign,
  getDiscountedAmount,
} from "helper-functions/CardHelpers";
import { getEngine } from "../engines";
import { safeMap } from "../engines/contract";
import { HOOK_EVENTS, runHook } from "../hooks";
import ProductCard from "../ProductCard";
import {
  fetchFollowedStoreIds,
  fetchStoreBadges,
  fetchStoreCoupons,
  fetchStoreItems,
  isStoreFollowed,
  normalizeStore,
  setStoreFollow,
} from "../adapters/storeAdapter";

const PAGE_SIZE = 12;

const StarIcon = () => (
  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
    <path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z" />
  </svg>
);

// Backend distance is in metres; matches the legacy "1k+ km" cap.
const formatDistance = (distance) => {
  const meters = Number(distance);
  if (!Number.isFinite(meters) || meters <= 0) return "";
  const km = meters / 1000;
  return km > 1000 ? "1k+ km" : `${km.toFixed(1)} km`;
};

const isDiscounted = (item) =>
  Number(
    getDiscountedAmount(
      item.price,
      item.discount,
      item.discount_type,
      item.store_discount,
      1
    )
  ) !== Number(item.price);

const couponOffText = (coupon, t) => {
  const discount = Number(coupon?.discount) || 0;
  if (coupon?.discount_type === "percent") return `${discount}% ${t("off")}`;
  return `${getAmountWithSign(discount)} ${t("off")}`;
};

const StorePage = ({ storeDetails, moduleId }) => {
  const { t } = useTranslation();
  const store = normalizeStore(storeDetails);
  const storeId = store?.id;
  const targetModuleId = moduleId || store?.moduleId;
  const engine = getEngine(store?.moduleType);

  const [categoryId, setCategoryId] = useState(0);
  const [tab, setTab] = useState("items");
  const [page, setPage] = useState(1);
  const [items, setItems] = useState([]);
  const [totalSize, setTotalSize] = useState(store?.totalItems || 0);
  const [loading, setLoading] = useState(true);
  const [failed, setFailed] = useState(false);
  const [reloadKey, setReloadKey] = useState(0);
  const [coupons, setCoupons] = useState([]);
  const [followed, setFollowed] = useState(false);
  const [followersCount, setFollowersCount] = useState(0);
  const [verified, setVerified] = useState(Boolean(store?.verified));

  useEffect(() => {
    setFollowed(storeId ? isStoreFollowed(storeId) : false);
    setVerified(Boolean(store?.verified));
  }, [storeId, store?.verified]);

  // Server follow state and trust badge override the device copy once they
  // load; a 503 / guest session leaves the device state in place.
  useEffect(() => {
    let alive = true;
    if (!storeId) return undefined;
    Promise.all([
      fetchFollowedStoreIds(targetModuleId),
      fetchStoreBadges({ ids: [storeId], moduleId: targetModuleId }),
    ]).then(([ids, badges]) => {
      if (!alive) return;
      if (Array.isArray(ids)) setFollowed(ids.includes(Number(storeId)));
      const badge = badges?.[String(storeId)];
      if (badge) {
        setVerified(Boolean(badge.verified));
        setFollowersCount(Number(badge.followers_count) || 0);
      }
    });
    return () => {
      alive = false;
    };
  }, [storeId, targetModuleId]);

  useEffect(() => {
    let alive = true;
    if (!storeId) return undefined;
    fetchStoreCoupons({ storeId, moduleId: targetModuleId }).then((list) => {
      if (alive) setCoupons(list);
    });
    return () => {
      alive = false;
    };
  }, [storeId, targetModuleId]);

  // Items, categories and offers all come from the store's own item list; a
  // missing zone is reported by the backend, so wait until one is stored.
  useEffect(() => {
    let alive = true;
    if (!storeId) return undefined;
    if (!window.localStorage.getItem("zoneid")) {
      setLoading(false);
      setFailed(true);
      return undefined;
    }
    setLoading(true);
    fetchStoreItems({
      storeId,
      categoryId,
      offset: page,
      limit: PAGE_SIZE,
      moduleId: targetModuleId,
    }).then((res) => {
      if (!alive) return;
      const normalized = safeMap(res.items, engine?.normalizeProduct);
      setFailed(res.failed);
      setTotalSize(res.totalSize);
      setItems((prev) => (page === 1 ? normalized : [...prev, ...normalized]));
      setLoading(false);
    });
    return () => {
      alive = false;
    };
  }, [storeId, categoryId, page, targetModuleId, engine, reloadKey]);

  const offers = useMemo(() => items.filter(isDiscounted), [items]);
  const shown = tab === "offers" ? offers : items;
  const hasMore = items.length > 0 && items.length < totalSize;

  if (!store) {
    return (
      <div className="as-wrap as-store-page">
        <div className="as-empty">
          {t("This store could not be found.")}
          <br />
          <a className="as-btn as-btn-primary" href="/store">
            {t("Browse all stores")}
          </a>
        </div>
      </div>
    );
  }

  const onFollow = async () => {
    const request = runHook(HOOK_EVENTS.storeBeforeFollow, { store });
    if (request.cancel) return;
    const next = !followed;
    setFollowed(next);
    const result = await setStoreFollow({ store, follow: next, moduleId: targetModuleId });
    setFollowed(result.followed);
    if (result.followersCount !== null) setFollowersCount(result.followersCount);
    toast.success(
      result.followed ? t("Following this store") : t("Unfollowed this store")
    );
  };

  const copyCode = (code) => {
    if (!code || typeof navigator === "undefined" || !navigator.clipboard) return;
    navigator.clipboard
      .writeText(code)
      .then(() => toast.success(t("Coupon code copied")))
      .catch(() => {});
  };

  const selectCategory = (id) => {
    setCategoryId(id);
    setPage(1);
  };

  const selectTab = (key) => {
    setTab(key);
  };

  return (
    <div className="as-wrap as-store-page">
      <section className="as-store-hero" aria-label={store.name}>
        <div className="as-store-cover">
          {store.cover ? <img src={store.cover} alt="" /> : null}
        </div>
        <div className="as-store-hero-body">
          <div className="as-store-hero-top">
            {store.logo ? (
              <img className="as-store-hero-logo" src={store.logo} alt="" />
            ) : (
              <span className="as-store-hero-logo as-store-hero-initial" aria-hidden="true">
                {store.name.charAt(0)}
              </span>
            )}
          </div>
          <div className="as-store-hero-copy">
            <div className="as-store-head">
              <h1 className="as-h2">{store.name}</h1>
              <button
                type="button"
                className={`as-btn ${followed ? "as-btn-light" : "as-btn-primary"} as-store-follow`}
                aria-pressed={followed}
                onClick={onFollow}
              >
                {followed ? t("Following") : t("Follow")}
              </button>
            </div>
            <div className="as-store-badges">
              {store.open ? (
                <span className="as-pill">{t("Open now")}</span>
              ) : (
                <span className="as-pill as-pill-danger">{t("Closed")}</span>
              )}
              {verified ? (
                <span className="as-pill as-pill-verified">{t("Verified seller")}</span>
              ) : null}
              {store.isFeatured ? <span className="as-pill">{t("Featured store")}</span> : null}
              {store.freeDelivery ? <span className="as-pill">{t("Free delivery")}</span> : null}
            </div>
            <div className="as-store-hero-meta">
              {store.rating > 0 ? (
                <span className="as-rating">
                  <StarIcon />
                  {store.rating.toFixed(1)}
                  {store.ratingCount > 0 ? <span>({store.ratingCount})</span> : null}
                </span>
              ) : (
                <span className="as-muted">{t("No reviews yet")}</span>
              )}
              {followersCount > 0 ? (
                <span>
                  {followersCount} {t("followers")}
                </span>
              ) : null}
              {store.deliveryTime ? <span>{store.deliveryTime}</span> : null}
              {formatDistance(store.distance) ? (
                <span>{formatDistance(store.distance)}</span>
              ) : null}
            </div>
          </div>
          <div className="as-store-facts">
            {store.address ? (
              <span>
                <strong>{t("Address")}</strong> {store.address}
              </span>
            ) : null}
            {store.phone ? (
              <span>
                <strong>{t("Phone")}</strong> {store.phone}
              </span>
            ) : null}
            {store.minimumOrder > 0 ? (
              <span>
                <strong>{t("Minimum order")}</strong> {getAmountWithSign(store.minimumOrder)}
              </span>
            ) : null}
          </div>
        </div>
      </section>

      {store.announcement ? (
        <div className="as-store-note" role="note">
          {store.announcement}
        </div>
      ) : null}

      <div className="as-section as-store-shop">
        <div className="as-tabs" role="tablist" aria-label={t("Store sections")}>
          <button
            type="button"
            role="tab"
            aria-selected={tab === "items"}
            className={`as-tab${tab === "items" ? " is-active" : ""}`}
            onClick={() => selectTab("items")}
          >
            {t("Products")}
          </button>
          <button
            type="button"
            role="tab"
            aria-selected={tab === "offers"}
            className={`as-tab${tab === "offers" ? " is-active" : ""}`}
            onClick={() => selectTab("offers")}
          >
            {t("Offers")}
            {offers.length > 0 ? ` (${offers.length})` : ""}
          </button>
        </div>

        {tab === "items" && store.categories.length > 0 ? (
          <div className="as-tabs as-store-cats" aria-label={t("Store categories")}>
            <button
              type="button"
              className={`as-tab${categoryId === 0 ? " is-active" : ""}`}
              aria-pressed={categoryId === 0}
              onClick={() => selectCategory(0)}
            >
              {t("All")}
            </button>
            {store.categories.map((category) => (
              <button
                key={category.id}
                type="button"
                className={`as-tab${categoryId === category.id ? " is-active" : ""}`}
                aria-pressed={categoryId === category.id}
                onClick={() => selectCategory(category.id)}
              >
                {category.name}
              </button>
            ))}
          </div>
        ) : null}

        {loading && items.length === 0 ? (
          <div className="as-grid" aria-busy="true" aria-label={t("Loading products")}>
            {[0, 1, 2, 3].map((key) => (
              <span key={key} className="as-skel as-product-skel" />
            ))}
          </div>
        ) : failed && items.length === 0 ? (
          <div className="as-empty">
            {t("Products could not be loaded right now.")}
            <br />
            <button
              type="button"
              className="as-btn as-btn-primary"
              onClick={() => setReloadKey((value) => value + 1)}
            >
              {t("Try again")}
            </button>
          </div>
        ) : shown.length === 0 ? (
          <div className="as-empty">
            {tab === "offers"
              ? t("No discounts on the loaded products.")
              : t("No products in this category yet.")}
          </div>
        ) : (
          <>
            <div className="as-grid">
              {shown.map((item) => (
                <ProductCard key={item.id} item={item} />
              ))}
            </div>
            {hasMore ? (
              <div className="as-store-more">
                <button
                  type="button"
                  className="as-btn as-btn-primary"
                  disabled={loading}
                  onClick={() => setPage((value) => value + 1)}
                >
                  {loading ? t("Loading...") : t("Show more products")}
                </button>
              </div>
            ) : null}
          </>
        )}
      </div>

      {coupons.length > 0 ? (
        <section className="as-section" aria-label={t("Daily coupons")}>
          <h2 className="as-h2">{t("Daily coupons")}</h2>
          <div className="as-coupon-list">
            {coupons.map((coupon) => (
              <div className="as-coupon" key={coupon.id || coupon.code}>
                <strong className="as-coupon-off">{couponOffText(coupon, t)}</strong>
                {Number(coupon.min_purchase) > 0 ? (
                  <p className="as-coupon-meta">
                    {t("Minimum order")} {getAmountWithSign(coupon.min_purchase)}
                  </p>
                ) : null}
                {coupon.code ? (
                  <button
                    type="button"
                    className="as-coupon-code"
                    onClick={() => copyCode(coupon.code)}
                    aria-label={`${t("Copy coupon code")} ${coupon.code}`}
                  >
                    <span>{coupon.code}</span>
                    <span aria-hidden="true">{t("Copy")}</span>
                  </button>
                ) : null}
              </div>
            ))}
          </div>
        </section>
      ) : null}
    </div>
  );
};

export default StorePage;
