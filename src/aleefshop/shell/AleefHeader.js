import { useEffect, useState } from "react";
import dynamic from "next/dynamic";
import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import i18n from "i18next";
import { useDispatch, useSelector } from "react-redux";
import toast from "react-hot-toast";

import { setSelectedModule } from "redux/slices/utils";
import { getModule } from "helper-functions/getLanguage";
import { getToken } from "helper-functions/getToken";
import { getCartListModuleWise } from "helper-functions/getCartListModuleWise";
import { useSettings } from "contexts/use-settings";
import useGetModule from "api-manage/hooks/react-query/useGetModule";

import CardView from "components/added-cart-view";
import WishListCardView from "components/wishlist";
import AccountPopover from "components/header/second-navbar/account-popover";
import { HOOK_EVENTS, runHook } from "../hooks";
import ZonePicker from "./ZonePicker";
import useShellCart from "./useShellCart";

const AuthModal = dynamic(() => import("components/auth/AuthModal"));

const IconPin = () => (
  <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true">
    <path
      fill="currentColor"
      d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"
    />
  </svg>
);
const IconHeart = () => (
  <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
    <path
      fill="currentColor"
      d="M12 21s-7.5-4.6-9.7-9A5.6 5.6 0 0 1 12 5.5 5.6 5.6 0 0 1 21.7 12C19.5 16.4 12 21 12 21Z"
    />
  </svg>
);
const IconCart = () => (
  <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
    <path
      fill="currentColor"
      d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM6.2 6l1.5 7.5A2 2 0 0 0 9.7 15h8.6a2 2 0 0 0 2-1.6L21.6 6H6.2ZM3 3h2.3l.6 1.5H22l-1.6 9.9a4 4 0 0 1-4 3.6H9.7a4 4 0 0 1-3.9-3.2L3.6 5H3V3Z"
    />
  </svg>
);
const IconUser = () => (
  <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
    <path
      fill="currentColor"
      d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5Z"
    />
  </svg>
);

const AleefHeader = () => {
  const { t } = useTranslation();
  const router = useRouter();
  const dispatch = useDispatch();
  const { configData } = useSelector((state) => state.configData);
  const { selectedModule } = useSelector((state) => state.utilsData);
  const { wishLists } = useSelector((state) => state.wishList);
  const { cartList } = useSelector((state) => state.cart);
  const { settings, saveSettings } = useSettings();

  const { isLoading: cartLoading, cartListRefetch } = useShellCart();
  const { data: modulesData, refetch: refetchModules } = useGetModule();

  const [zoneOpen, setZoneOpen] = useState(false);
  const [location, setLocation] = useState("");
  const [language, setLanguage] = useState("en");
  const [searchValue, setSearchValue] = useState("");
  const [signedIn, setSignedIn] = useState(false);
  const [anchorEl, setAnchorEl] = useState(null);
  const [cartOpen, setCartOpen] = useState(false);
  const [wishOpen, setWishOpen] = useState(false);
  const [authOpen, setAuthOpen] = useState(false);
  const [modalFor, setModalFor] = useState("sign-in");
  const [moduleType, setModuleType] = useState("");

  useEffect(() => {
    refetchModules();
    setLocation(localStorage.getItem("location") || "");
    setSignedIn(Boolean(getToken()));
    try {
      setLanguage(JSON.parse(localStorage.getItem("language-setting")) || "en");
    } catch (e) {
      setLanguage("en");
    }
    setModuleType(getModule()?.module_type || "");
    if (!localStorage.getItem("zoneid")) setZoneOpen(true);
  }, [refetchModules]);

  useEffect(() => {
    if (selectedModule?.module_type) setModuleType(selectedModule.module_type);
  }, [selectedModule]);

  // Bottom nav and other widgets ask the header to open its drawers.
  useEffect(() => {
    const openCart = () => setCartOpen(true);
    const openZone = () => setZoneOpen(true);
    window.addEventListener("aleefshop:open-cart", openCart);
    window.addEventListener("aleefshop:open-zone-picker", openZone);
    return () => {
      window.removeEventListener("aleefshop:open-cart", openCart);
      window.removeEventListener("aleefshop:open-zone-picker", openZone);
    };
  }, []);

  const allowedTypes = configData?.module_config?.module_type || [];
  const modules = (Array.isArray(modulesData) ? modulesData : []).filter(
    (item) => allowedTypes.length === 0 || allowedTypes.includes(item.module_type)
  );
  const totalWishList =
    (wishLists?.item?.length || 0) + (wishLists?.store?.length || 0);
  const cartCount = getCartListModuleWise(cartList)?.length || 0;
  const languages = configData?.language || [];
  const homeHref = "/home";

  const submitSearch = (event) => {
    event.preventDefault();
    const value = searchValue.trim();
    if (!value) return;
    const request = runHook(HOOK_EVENTS.searchBeforeSubmit, { search: value });
    if (request.cancel) return;
    router.push({
      pathname: "/home",
      query: { search: request.search, data_type: "searched" },
    });
  };

  const selectModule = (item) => {
    const request = runHook(HOOK_EVENTS.moduleBeforeSelect, { item });
    if (request.cancel) return;
    localStorage.setItem("module", JSON.stringify(item));
    dispatch(setSelectedModule(item));
    setModuleType(item.module_type);
    if (router.pathname !== "/home" || router.query.data_type) {
      router.push("/home");
    }
  };

  const changeLanguage = (lan) => {
    i18n.changeLanguage(lan);
    localStorage.setItem("language-setting", JSON.stringify(lan));
    saveSettings?.({
      direction: lan === "en" ? "ltr" : "rtl",
      responsiveFontSizes: settings?.responsiveFontSizes,
      theme: settings?.theme,
    });
    window.location.reload();
  };

  const openWishlist = () => {
    if (!localStorage.getItem("token")) {
      toast.error(t("Please login"));
      return;
    }
    setWishOpen(true);
  };

  const closeAuth = () => {
    setAuthOpen(false);
    setModalFor("sign-in");
    // Sign-in writes the token from inside the modal, so re-read it on close.
    setSignedIn(Boolean(getToken()));
    cartListRefetch();
  };

  const openAccount = (event) => {
    if (!getToken()) {
      setModalFor("sign-in");
      setAuthOpen(true);
      return;
    }
    setAnchorEl(event.currentTarget);
  };

  return (
    <>
      <header className="as-header">
        <div className="as-header-inner">
          <button
            type="button"
            className="as-logo"
            onClick={() => router.push(homeHref)}
            aria-label={`${configData?.business_name || "AleefShop"} ${t("Home")}`}
          >
            {configData?.logo_full_url ? (
              <img
                src={configData.logo_full_url}
                alt={configData?.business_name || "AleefShop"}
              />
            ) : (
              <span>{configData?.business_name || "AleefShop"}</span>
            )}
          </button>

          <button
            type="button"
            className="as-loc"
            onClick={() => setZoneOpen(true)}
          >
            <IconPin />
            <span className="as-loc-text">
              <small>{t("Deliver to")}</small>
              <b>{location || t("Choose your zone")}</b>
            </span>
          </button>

          <form className="as-search" role="search" onSubmit={submitSearch}>
            <input
              type="search"
              value={searchValue}
              onChange={(e) => setSearchValue(e.target.value)}
              placeholder={t("Search products and stores")}
              aria-label={t("Search products and stores")}
            />
            <button type="submit" className="as-search-btn">
              {t("Search")}
            </button>
          </form>

          <div className="as-header-actions">
            {languages.length > 0 && (
              <label className="as-lang">
                <span className="as-sr">{t("Language")}</span>
                <select
                  value={language}
                  onChange={(e) => changeLanguage(e.target.value)}
                  aria-label={t("Language")}
                >
                  {languages.map((lan) => (
                    <option key={lan.key} value={lan.key}>
                      {lan.value}
                    </option>
                  ))}
                </select>
              </label>
            )}
            <button
              type="button"
              className="as-icon-btn"
              onClick={openWishlist}
              aria-label={t("Wishlist")}
            >
              <IconHeart />
              {totalWishList > 0 && <span className="as-count">{totalWishList}</span>}
            </button>
            <button
              type="button"
              className="as-icon-btn"
              onClick={() => setCartOpen(true)}
              aria-label={t("Cart")}
            >
              <IconCart />
              {cartCount > 0 && <span className="as-count">{cartCount}</span>}
            </button>
            {signedIn ? (
              <button
                type="button"
                className="as-icon-btn as-account-btn"
                onClick={openAccount}
                aria-label={t("My account")}
              >
                <IconUser />
                <span>{t("My account")}</span>
              </button>
            ) : (
              <button
                type="button"
                className="as-signin-btn"
                onClick={() => {
                  setModalFor("sign-in");
                  setAuthOpen(true);
                }}
              >
                {t("Sign In")}
              </button>
            )}
          </div>
        </div>

        {modules.length > 0 && (
          <nav className="as-modtabs" aria-label={t("Modules")}>
            {modules.map((item) => (
              <button
                key={item.id}
                type="button"
                className={`as-modtab${
                  item.module_type === moduleType ? " is-active" : ""
                }`}
                onClick={() => selectModule(item)}
                aria-pressed={item.module_type === moduleType}
              >
                {item.module_name || item.module_type}
              </button>
            ))}
          </nav>
        )}
      </header>

      <ZonePicker open={zoneOpen} onClose={() => setZoneOpen(false)} />

      {signedIn && (
        <AccountPopover
          anchorEl={anchorEl}
          onClose={() => setAnchorEl(null)}
          open={Boolean(anchorEl)}
        />
      )}
      {!!cartOpen && (
        <CardView
          isLoading={cartLoading}
          sideDrawerOpen={cartOpen}
          setSideDrawerOpen={setCartOpen}
          cartList={cartList}
        />
      )}
      {!!wishOpen && (
        <WishListCardView
          sideDrawerOpen={wishOpen}
          setSideDrawerOpen={setWishOpen}
        />
      )}
      <AuthModal
        modalFor={modalFor}
        setModalFor={setModalFor}
        open={authOpen}
        handleClose={closeAuth}
      />
    </>
  );
};

export default AleefHeader;
