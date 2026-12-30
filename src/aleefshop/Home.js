import { useEffect, useMemo, useRef, useState } from "react";
import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import { getModuleId } from "helper-functions/getModuleId";
import { getAmountWithSign } from "helper-functions/CardHelpers";
import useGetBanners from "api-manage/hooks/react-query/useGetBanners";
import useGetCoupons from "api-manage/hooks/react-query/useGetCoupons";
import { useGetFeaturedCategories } from "api-manage/hooks/react-query/all-category/all-categorys";
import useGetPopularItemsNearby from "api-manage/hooks/react-query/useGetPopularItemsNearby";
import useGetMostReviewed from "api-manage/hooks/react-query/useGetMostReviewed";
import { useGetPopularStoreWithoutInfiniteScroll } from "api-manage/hooks/react-query/store/useGetPopularStore";
import AleefProductCard from "./ProductCard";
import AleefStoreCard from "./StoreCard";
import RailSection from "./RailSection";
import { safeMap } from "./engines/contract";
import { engineHasSection, useModuleEngine } from "./engines";
import { HOOK_EVENTS, runHook } from "./hooks";

const MODULE_LABELS = {
  grocery: "Grocery",
  food: "Food",
  pharmacy: "Pharmacy",
  ecommerce: "eCommerce",
  parcel: "Parcel",
};

const toArray = (value) => (Array.isArray(value) ? value : []);

const AleefHome = ({ configData, modules, onSelectModule }) => {
  const { t } = useTranslation();
  const router = useRouter();
  const catalogRef = useRef(null);
  const engine = useModuleEngine();
  // Rails are zone-scoped; wait until a zone is chosen so the page does not
  // fire requests the backend rejects and does not flash an empty state.
  const [hasZone, setHasZone] = useState(null);

  const { data: bannersData, refetch: refetchBanners } = useGetBanners();
  const { data: couponsData, refetch: refetchCoupons } = useGetCoupons();
  const {
    data: categoriesData,
    refetch: refetchCategories,
    isLoading: categoriesLoading,
  } = useGetFeaturedCategories();
  const {
    data: popularData,
    refetch: refetchPopular,
    isLoading: popularLoading,
  } = useGetPopularItemsNearby({ offset: 1, type: "all" });
  const {
    data: reviewedData,
    refetch: refetchReviewed,
    isLoading: reviewedLoading,
  } = useGetMostReviewed({ offset: 1, type: "all" });
  const {
    data: storesData,
    refetch: refetchStores,
    isLoading: storesLoading,
  } = useGetPopularStoreWithoutInfiniteScroll({
    type: "all",
    searchKey: "aleef-home-popular-stores",
  });

  useEffect(() => {
    const readZone = () => setHasZone(Boolean(localStorage.getItem("zoneid")));
    readZone();
    window.addEventListener("aleefshop:zone-change", readZone);
    return () => window.removeEventListener("aleefshop:zone-change", readZone);
  }, []);

  useEffect(() => {
    if (hasZone !== true) return;
    refetchBanners();
    refetchCoupons();
    refetchCategories();
    refetchPopular();
    refetchReviewed();
    refetchStores();
  }, [
    hasZone,
    refetchBanners,
    refetchCoupons,
    refetchCategories,
    refetchPopular,
    refetchReviewed,
    refetchStores,
  ]);

  const banners = useMemo(() => {
    const merged = [...toArray(bannersData?.banners)];
    toArray(bannersData?.campaigns).forEach((item) =>
      merged.push({ ...item, isCampaign: true })
    );
    return merged.filter((item) => item?.image_full_url);
  }, [bannersData]);

  const categories = toArray(categoriesData?.data).filter(
    (item) => item?.image_full_url
  );
  // Engine normalizers keep every card safe even if a module returns a new shape.
  const popularItems = safeMap(popularData?.products, engine.normalizeProduct);
  const reviewedItems = safeMap(reviewedData?.products, engine.normalizeProduct);
  const stores = safeMap(storesData?.stores, engine.normalizeStore);
  const coupons = Array.isArray(couponsData)
    ? couponsData
    : toArray(couponsData?.coupons);

  // `/api/v1/module` can be unavailable while `configData.module_config`
  // still lists enabled module types, so fall back to that list.
  const moduleCards = useMemo(() => {
    const fromApi = toArray(modules);
    if (fromApi.length > 0) {
      return fromApi.map((item) => ({
        id: item.id,
        name: item.module_name,
        type: item.module_type,
        icon: item.icon_full_url,
        raw: item,
      }));
    }
    const moduleType = configData?.module_config?.module_type;
    return toArray(moduleType).map((type) => ({
      id: type,
      name: t(MODULE_LABELS[type] || type),
      type,
      icon: null,
      raw: null,
    }));
  }, [modules, configData, t]);

  const handleBannerClick = (banner) => {
    if (banner?.isCampaign) {
      router.push({
        pathname: "/campaigns/[id]",
        query: {
          id: `${banner.id}`,
          module_id: `${banner.module_id || getModuleId()}`,
        },
      });
    } else if (banner?.type === "store_wise" && banner?.store) {
      router.push({
        pathname: "/store/[id]",
        query: {
          id: `${banner.store.slug || banner.store.id}`,
          module_id: `${banner.store.module_id || getModuleId()}`,
          store_zone_id: `${banner.store.zone_id}`,
        },
      });
    } else if (banner?.type === "item_wise" && banner?.item) {
      router.push({
        pathname: "/product/[id]",
        query: {
          id: `${banner.item.slug || banner.item.id}`,
          module_id: `${banner.item.module_id || getModuleId()}`,
        },
      });
    } else if (banner?.link) {
      window.open(banner.link, "_blank", "noopener,noreferrer");
    }
  };

  const openCategory = (item) => {
    router.push({
      pathname: "/home",
      query: {
        search: "category",
        id: item.id,
        module_id: item.module_id || getModuleId(),
        name: item.name,
        data_type: "category",
      },
    });
  };

  const handleModuleClick = (card) => {
    const request = runHook(HOOK_EVENTS.moduleBeforeSelect, { card });
    if (request.cancel) return;
    const target = request.card || card;
    if (target.raw && typeof onSelectModule === "function") {
      onSelectModule(target.raw);
    } else {
      router.push("/store");
    }
  };

  const scrollToCatalog = () => {
    catalogRef.current?.scrollIntoView({ behavior: "smooth", block: "start" });
  };

  const businessName = configData?.business_name || "AleefShop";

  return (
    <div className="aleef">
      <div className="as-wrap">
        <section className="as-hero">
          <div>
            <span className="as-eyebrow">{businessName}</span>
            <h1>{t("Everything you need, from every store near you")}</h1>
            <p>
              {t(
                "Shop groceries, food, pharmacy and more in one place. One cart, one checkout, delivered to your zone."
              )}
            </p>
            <div className="as-hero-cta">
              <button
                type="button"
                className="as-btn as-btn-primary"
                onClick={scrollToCatalog}
              >
                {t("Start shopping")}
              </button>
              <button
                type="button"
                className="as-btn as-btn-ghost"
                onClick={() => router.push("/store")}
              >
                {t("Browse stores")}
              </button>
            </div>
          </div>
          <div className="as-hero-side">
            <div className="as-hero-tile">
              <b>{businessName}</b>
              <span>{configData?.currency_symbol ? configData.currency_symbol : t("Local pricing")}</span>
            </div>
            <div className="as-hero-tile">
              <b>{moduleCards.length > 0 ? `${moduleCards.length} ${moduleCards.length === 1 ? "module" : t("modules")}` : t("Multi-vendor")}</b>
              <span>{t("Local stores, local delivery zones")}</span>
            </div>
          </div>
        </section>

        {hasZone === false ? (
          <section className="as-section">
            <div className="as-empty">
              <p>
                {t("Choose your delivery zone to see products and stores near you.")}
              </p>
              <button
                type="button"
                className="as-btn as-btn-primary"
                onClick={() =>
                  window.dispatchEvent(new CustomEvent("aleefshop:open-zone-picker"))
                }
              >
                {t("Choose your zone")}
              </button>
            </div>
          </section>
        ) : null}

        {engineHasSection(engine, "banners") && banners.length > 0 ? (
          <RailSection title={t("Featured offers")} ariaLabel={t("Featured offers")}>
            {banners.map((banner, index) => (
              <button
                key={`${banner.id || index}`}
                type="button"
                className="as-banner-btn"
                onClick={() => handleBannerClick(banner)}
                aria-label={banner.title || t("Featured offer")}
              >
                <img src={banner.image_full_url} alt="" loading="lazy" />
              </button>
            ))}
          </RailSection>
        ) : null}

        {engineHasSection(engine, "modules") && moduleCards.length > 0 ? (
          <RailSection
            eyebrow={t("One shop")}
            title={t("Shop by module")}
            subtitle={t("Pick a module to switch the app to that store type")}
            ariaLabel={t("Modules")}
          >
            {moduleCards.map((card) => (
              <button
                key={`${card.type}-${card.id}`}
                type="button"
                className="as-card-btn as-module-card"
                onClick={() => handleModuleClick(card)}
                aria-label={card.name}
              >
                {card.icon ? (
                  <img className="as-module-ico" src={card.icon} alt="" loading="lazy" />
                ) : (
                  <span className="as-module-ico" aria-hidden="true" />
                )}
                <span className="as-module-title">{card.name}</span>
              </button>
            ))}
          </RailSection>
        ) : null}

        {engineHasSection(engine, "categories") && ((hasZone === true && categoriesLoading) || categories.length > 0) ? (
          <RailSection
            title={t("Categories")}
            ariaLabel={t("Categories")}
            testId="aleef-categories"
          >
            {categoriesLoading
              ? [...Array(6)].map((_, index) => (
                  <span key={index} className="as-skel as-skel-card" />
                ))
              : categories.map((item) => (
                  <button
                    key={item.id}
                    type="button"
                    className="as-card-btn as-cat-card"
                    onClick={() => openCategory(item)}
                    aria-label={item.name}
                  >
                    <img src={item.image_full_url} alt="" loading="lazy" />
                    <span>{item.name}</span>
                  </button>
                ))}
          </RailSection>
        ) : null}

        <div ref={catalogRef}>
          {engineHasSection(engine, "popular") && ((hasZone === true && popularLoading) || popularItems.length > 0) ? (
            <RailSection
              eyebrow={t("Near you")}
              title={t("Popular items")}
              ariaLabel={t("Popular items")}
              testId="aleef-popular-items"
            >
              {popularLoading
                ? [...Array(6)].map((_, index) => (
                    <span key={index} className="as-skel as-skel-card" />
                  ))
                : popularItems.map((item) => (
                    <AleefProductCard key={item.id} item={item} />
                  ))}
            </RailSection>
          ) : null}
        </div>

        {engineHasSection(engine, "stores") && ((hasZone === true && storesLoading) || stores.length > 0) ? (
          <RailSection
            title={t("Popular stores")}
            subtitle={t("Open a store to see its own categories, products and coupons")}
            ariaLabel={t("Popular stores")}
            testId="aleef-popular-stores"
          >
            {storesLoading
              ? [...Array(5)].map((_, index) => (
                  <span key={index} className="as-skel as-skel-card" />
                ))
              : stores.map((store) => (
                  <AleefStoreCard key={store.id} store={store} />
                ))}
          </RailSection>
        ) : null}

        {engineHasSection(engine, "reviewed") && ((hasZone === true && reviewedLoading) || reviewedItems.length > 0) ? (
          <RailSection
            title={t("Best reviewed")}
            ariaLabel={t("Best reviewed")}
            testId="aleef-reviewed-items"
          >
            {reviewedLoading
              ? [...Array(6)].map((_, index) => (
                  <span key={index} className="as-skel as-skel-card" />
                ))
              : reviewedItems.map((item) => (
                  <AleefProductCard key={item.id} item={item} />
                ))}
          </RailSection>
        ) : null}

        {engineHasSection(engine, "coupons") && engine.capabilities.coupons && coupons.length > 0 ? (
          <RailSection title={t("Coupons & offers")} ariaLabel={t("Coupons & offers")}>
            {coupons.map((coupon) => (
              <CouponCard key={coupon.id || coupon.code} coupon={coupon} />
            ))}
          </RailSection>
        ) : null}

        {hasZone === true && !popularLoading && !storesLoading && popularItems.length === 0 && stores.length === 0 ? (
          <section className="as-section">
            <div className="as-empty">
              {t("Nothing is available in your area yet. Try another zone or check back soon.")}
            </div>
          </section>
        ) : null}
      </div>
    </div>
  );
};

const CouponCard = ({ coupon }) => {
  const { t } = useTranslation();
  const [copied, setCopied] = useState(false);

  const copyCode = async () => {
    if (!coupon?.code) return;
    try {
      await navigator.clipboard.writeText(coupon.code);
      setCopied(true);
      setTimeout(() => setCopied(false), 1500);
    } catch (e) {
      setCopied(false);
    }
  };

  const discountLabel =
    coupon?.discount_type === "percent"
      ? `${coupon.discount}%`
      : getAmountWithSign(coupon?.discount);

  return (
    <div className="as-coupon">
      <div className="as-coupon-head">
        <span className="as-coupon-off">{discountLabel}</span>
        {coupon?.discount_type === "percent" ? (
          <span className="as-badge">{t("OFF")}</span>
        ) : null}
      </div>
      {Number(coupon?.min_purchase) > 0 ? (
        <p className="as-coupon-meta">
          {t("Minimum purchase")} {getAmountWithSign(coupon.min_purchase)}
        </p>
      ) : null}
      <div className="as-coupon-code">
        <span>{coupon?.code}</span>
        <button type="button" className="as-btn as-btn-primary" onClick={copyCode}>
          {copied ? t("Copied") : t("Copy")}
        </button>
      </div>
    </div>
  );
};

export default AleefHome;
