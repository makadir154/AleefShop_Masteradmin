import { useEffect, useMemo, useState } from "react";
import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import AleefStoreCard from "../StoreCard";
import { STORE_LIST_FILTERS, fetchStoreList } from "../adapters/storeAdapter";

const PAGE_SIZE = 12;

// Copy for the curated list pages (/store/latest, /store/popular,
// /store/top-offer-nearby); without a preset the page is the filtered list.
const PRESET_COPY = {
  latest: { title: "New stores" },
  popular: { title: "Popular stores" },
  top_offer_near_me: { title: "Top offers near you" },
};

const openZonePicker = () => {
  if (typeof window !== "undefined") {
    window.dispatchEvent(new window.Event("aleefshop:open-zone-picker"));
  }
};

const StoreListPage = ({ preset = null }) => {
  const { t } = useTranslation();
  const router = useRouter();
  const [filter, setFilter] = useState("all");
  const [page, setPage] = useState(1);
  const [stores, setStores] = useState([]);
  const [totalSize, setTotalSize] = useState(0);
  const [loading, setLoading] = useState(true);
  const [failed, setFailed] = useState(false);
  const [query, setQuery] = useState("");
  const [hasZone, setHasZone] = useState(null);
  const [reloadKey, setReloadKey] = useState(0);

  useEffect(() => {
    const readZone = () =>
      setHasZone(Boolean(window.localStorage.getItem("zoneid")));
    readZone();
    window.addEventListener("aleefshop:zone-change", readZone);
    return () => window.removeEventListener("aleefshop:zone-change", readZone);
  }, []);

  // Store lists are zone-scoped; without a zone the backend rejects the call,
  // so the page asks for a zone first instead of flashing an empty result.
  useEffect(() => {
    if (hasZone !== true) return undefined;
    let alive = true;
    setLoading(true);
    fetchStoreList({ filter, preset, offset: page, limit: PAGE_SIZE }).then((res) => {
      if (!alive) return;
      setFailed(res.failed);
      setTotalSize(res.totalSize);
      setStores((prev) => (page === 1 ? res.stores : [...prev, ...res.stores]));
      setLoading(false);
    });
    return () => {
      alive = false;
    };
  }, [hasZone, filter, preset, page, reloadKey]);

  const visible = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return stores;
    return stores.filter((store) =>
      `${store.name} ${store.address}`.toLowerCase().includes(q)
    );
  }, [stores, query]);

  const hasMore = stores.length > 0 && stores.length < totalSize;
  const showSkeleton = hasZone === null || (loading && stores.length === 0);

  return (
    <div className="as-wrap as-store-list">
      <header className="as-head">
        <div className="as-head-copy">
          <span className="as-eyebrow">{t("Shop by seller")}</span>
          <h1 className="as-h2">
            {preset ? t(PRESET_COPY[preset]?.title || "Stores") : t("Stores")}
          </h1>
        </div>
        {preset && (
          <button
            type="button"
            className="as-link-btn"
            onClick={() => router.push("/store")}
          >
            {t("All stores")} →
          </button>
        )}
      </header>

      {!preset && (
      <div className="as-tabs" role="tablist" aria-label={t("Store filters")}>
        {STORE_LIST_FILTERS.map((entry) => (
          <button
            key={entry.key}
            type="button"
            role="tab"
            aria-selected={filter === entry.key}
            className={`as-tab${filter === entry.key ? " is-active" : ""}`}
            onClick={() => {
              if (entry.key === filter) return;
              setFilter(entry.key);
              setPage(1);
              setStores([]);
            }}
          >
            {t(entry.label)}
          </button>
        ))}
      </div>
      )}

      <div className="as-search as-store-search">
        <input
          type="search"
          value={query}
          onChange={(event) => setQuery(event.target.value)}
          placeholder={t("Search loaded stores by name or area")}
          aria-label={t("Search stores")}
        />
      </div>

      {hasZone === false ? (
        <div className="as-empty">
          {t("Choose your delivery zone to see the stores near you.")}
          <br />
          <button type="button" className="as-btn as-btn-primary" onClick={openZonePicker}>
            {t("Choose your zone")}
          </button>
        </div>
      ) : showSkeleton ? (
        <div className="as-store-grid" aria-busy="true" aria-label={t("Loading stores")}>
          {[0, 1, 2, 3, 4, 5].map((key) => (
            <span key={key} className="as-skel as-store-skel" />
          ))}
        </div>
      ) : failed && stores.length === 0 ? (
        <div className="as-empty">
          {t("Stores could not be loaded right now.")}
          <br />
          <button
            type="button"
            className="as-btn as-btn-primary"
            onClick={() => setReloadKey((value) => value + 1)}
          >
            {t("Try again")}
          </button>
        </div>
      ) : visible.length === 0 ? (
        <div className="as-empty">
          {query.trim()
            ? t("No loaded store matches your search.")
            : t("No stores found in your zone yet.")}
        </div>
      ) : (
        <>
          <div className="as-store-grid">
            {visible.map((store) => (
              <AleefStoreCard key={store.id} store={store} />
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
                {loading ? t("Loading...") : t("Show more stores")}
              </button>
            </div>
          ) : null}
        </>
      )}
    </div>
  );
};

export default StoreListPage;
