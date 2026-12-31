import { useEffect, useState } from "react";
import { useQuery, useQueryClient } from "react-query";
import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import toast from "react-hot-toast";
import { getToken } from "helper-functions/getToken";
import AleefProductCard from "../ProductCard";
import AleefStoreCard from "../StoreCard";
import { fetchWishlist, setWishlistEntry } from "../adapters/wishlistAdapter";

const RemoveButton = ({ label, busy, onClick }) => (
  <button
    type="button"
    className="as-wish-remove"
    aria-label={label}
    disabled={busy}
    onClick={onClick}
  >
    <span aria-hidden="true">&#10005;</span>
  </button>
);

const WishlistPage = () => {
  const { t } = useTranslation();
  const router = useRouter();
  const queryClient = useQueryClient();
  const [signedIn, setSignedIn] = useState(false);
  const [busyId, setBusyId] = useState(null);

  // The token lives in localStorage, so it is only known after mount.
  useEffect(() => {
    setSignedIn(Boolean(getToken()));
  }, []);

  const query = useQuery(["aleefshop-wishlist"], fetchWishlist, {
    enabled: signedIn,
    staleTime: 15000,
    retry: false,
  });
  const data = query.data;

  const openAuth = () => {
    window.dispatchEvent(new CustomEvent("aleefshop:open-auth"));
  };

  const removeEntry = async (target, id) => {
    const key = `${target}-${id}`;
    setBusyId(key);
    const result = await setWishlistEntry({ target, id, on: false });
    setBusyId(null);
    if (!result.ok) {
      toast.error(t(result.error));
      return;
    }
    toast.success(t("Removed from wishlist"));
    queryClient.invalidateQueries(["aleefshop-wishlist"]);
  };

  const items = data?.items || [];
  const stores = data?.stores || [];

  return (
    <div className="aleef">
      <div className="as-wrap as-wishlist">
        <header className="as-wishlist-head">
          <h1>{t("My wishlist")}</h1>
          {signedIn && !query.isLoading && !data?.unavailable ? (
            <p>
              {items.length + stores.length} {t("saved")}
            </p>
          ) : null}
        </header>

        {!signedIn ? (
          <div className="as-empty">
            <p>{t("Sign in to see the products and stores you saved.")}</p>
            <button type="button" className="as-btn as-btn-primary" onClick={openAuth}>
              {t("Sign in")}
            </button>
          </div>
        ) : query.isLoading ? (
          <div className="as-wishlist-grid">
            {[0, 1, 2, 3].map((n) => (
              <span key={n} className="as-skel as-skel-card" />
            ))}
          </div>
        ) : query.isError || data?.failed ? (
          <div className="as-empty">
            <p>{t("Could not load your wishlist. Please try again.")}</p>
            <button
              type="button"
              className="as-btn as-btn-primary"
              onClick={() => query.refetch()}
            >
              {t("Retry")}
            </button>
          </div>
        ) : data?.unavailable ? (
          <div className="as-empty">
            <p>{t("Wishlist is not available on this server yet.")}</p>
          </div>
        ) : items.length === 0 && stores.length === 0 ? (
          <div className="as-empty">
            <p>{t("Your wishlist is empty.")}</p>
            <button
              type="button"
              className="as-btn as-btn-primary"
              onClick={() => router.push("/home")}
            >
              {t("Browse products")}
            </button>
          </div>
        ) : (
          <>
            {items.length > 0 ? (
              <section aria-label={t("Wishlisted products")}>
                <h2 className="as-wishlist-title">{t("Products")}</h2>
                <div className="as-wishlist-grid">
                  {items.map((item) => (
                    <div key={`item-${item.id}`} className="as-wish-item">
                      <AleefProductCard item={item} />
                      <RemoveButton
                        label={`${t("Remove")} ${item.name} ${t("from wishlist")}`}
                        busy={busyId === `item-${item.id}`}
                        onClick={() => removeEntry("item", item.id)}
                      />
                    </div>
                  ))}
                </div>
              </section>
            ) : null}

            {stores.length > 0 ? (
              <section aria-label={t("Wishlisted stores")}>
                <h2 className="as-wishlist-title">{t("Stores")}</h2>
                <div className="as-wishlist-grid">
                  {stores.map((store) => (
                    <div key={`store-${store.id}`} className="as-wish-item">
                      <AleefStoreCard store={store} />
                      <RemoveButton
                        label={`${t("Remove")} ${store.name} ${t("from wishlist")}`}
                        busy={busyId === `store-${store.id}`}
                        onClick={() => removeEntry("store", store.id)}
                      />
                    </div>
                  ))}
                </div>
              </section>
            ) : null}
          </>
        )}
      </div>
    </div>
  );
};

export default WishlistPage;
