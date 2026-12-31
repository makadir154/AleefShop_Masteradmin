import { useRouter } from "next/router";
import { getCurrentModuleType } from "helper-functions/getCurrentModuleType";
import { getModuleId } from "helper-functions/getModuleId";
import { HOOK_EVENTS, runHook } from "./hooks";

const StarIcon = () => (
  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
    <path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z" />
  </svg>
);

const AleefStoreCard = ({ store }) => {
  const router = useRouter();
  if (!store) return null;

  const rating = Number(store.avg_rating);
  // Same route contract as the existing StoreCard, but the store's own module
  // wins so sellers from other modules open correctly from the mixed home.
  const openStore = () => {
    const request = runHook(HOOK_EVENTS.storeBeforeOpen, {
      store,
      pathname: "/store/[id]",
      query: {
        id: `${store.slug ? store.slug : store.id}`,
        module_id: `${store.module_id || getModuleId()}`,
        module_type: store.module_type || getCurrentModuleType(),
        store_zone_id: `${store.zoneId ?? store.zone_id}`,
        distance: store.distance,
      },
    });
    if (!request.cancel) {
      router.push({ pathname: request.pathname, query: request.query });
    }
  };

  return (
    <button
      type="button"
      className="as-card-btn as-store-card"
      onClick={openStore}
      aria-label={store.name}
    >
      {store.logo_full_url ? (
        <img
          className="as-store-logo"
          src={store.logo_full_url}
          alt=""
          loading="lazy"
        />
      ) : null}
      <span className="as-store-copy">
        <span className="as-store-title">{store.name}</span>
        {rating > 0 ? (
          <span className="as-rating">
            <StarIcon />
            {rating.toFixed(1)}
            {Number(store.rating_count) > 0 ? (
              <span> ({store.rating_count})</span>
            ) : null}
          </span>
        ) : null}
        {store.delivery_time ? (
          <span className="as-store-name">{store.delivery_time}</span>
        ) : null}
      </span>
    </button>
  );
};

export default AleefStoreCard;
