import { useEffect, useRef, useState } from "react";
import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import { useSelector } from "react-redux";
import AccountCircleIcon from "@mui/icons-material/AccountCircle";
import ShoppingCartCheckoutIcon from "@mui/icons-material/ShoppingCartCheckout";
import ConfirmationNumberIcon from "@mui/icons-material/ConfirmationNumber";
import WalletIcon from "@mui/icons-material/Wallet";
import LoyaltyIcon from "@mui/icons-material/Loyalty";
import SendToMobileIcon from "@mui/icons-material/SendToMobile";
import ChatBubbleOutlineIcon from "@mui/icons-material/ChatBubbleOutline";
import SettingsIcon from "@mui/icons-material/Settings";
import LocalShippingOutlinedIcon from "@mui/icons-material/LocalShippingOutlined";
import UpgradeOutlinedIcon from "@mui/icons-material/UpgradeOutlined";
import AttachMoneyIcon from "@mui/icons-material/AttachMoney";
import FavoriteBorderIcon from "@mui/icons-material/FavoriteBorder";
import CasinoOutlinedIcon from "@mui/icons-material/CasinoOutlined";
import GroupsOutlinedIcon from "@mui/icons-material/GroupsOutlined";
import AutorenewOutlinedIcon from "@mui/icons-material/AutorenewOutlined";
import PublicOutlinedIcon from "@mui/icons-material/PublicOutlined";
import LiveTvOutlinedIcon from "@mui/icons-material/LiveTvOutlined";
import { getAmountWithSign } from "helper-functions/CardHelpers";
import useGetUserInfo from "api-manage/hooks/react-query/user/useGetUserInfo";
import useGetWalletTransactionsList from "api-manage/hooks/react-query/useGetWalletTransactionsList";
import useGetLoyaltyPointTransactionsList from "api-manage/hooks/react-query/loyalty-points/useGetLoyaltyPointTransactionList";
import useGetMyOrdersList from "api-manage/hooks/react-query/order/useGetMyOrdersList";
import useGetCoupons from "api-manage/hooks/react-query/useGetCoupons";
import { HOOK_EVENTS, runHook } from "../hooks";
import AccountLedger from "./AccountLedger";
import AccountSectionPanel, { SECTION_META } from "./AccountSectionBody";
import {
  normalizeCoupon,
  normalizeOrder,
  normalizeTransaction,
  rowsFromResponse,
} from "./ledgerRows";

const TABS = ["orders", "wallet", "loyalty", "coupons"];

const SECTION_ORDER = [
  "overview",
  "kyc",
  "walletLedger",
  "rewards",
  "referrals",
  "rankJourney",
  "proPortfolio",
  "collaboration",
  "vendorSubscriptions",
  "khatabook",
  "returns",
  "support",
  "security",
];

// Old + new account features. A feature either switches the ledger tab
// ("tab") or opens an existing account page ("path").
const FEATURES = [
  {
    id: "orders",
    title: "My orders",
    icon: <ShoppingCartCheckoutIcon />,
    tab: "orders",
    subs: [
      { label: "Orders ledger", tab: "orders" },
      { label: "Track order", path: "/track-order" },
    ],
  },
  {
    id: "wallet",
    title: "Wallet",
    icon: <WalletIcon />,
    tab: "wallet",
    flag: "customer_wallet_status",
    subs: [
      { label: "Wallet ledger", tab: "wallet" },
      { label: "Add fund", path: "/profile?page=wallet" },
    ],
  },
  {
    id: "loyalty",
    title: "Loyalty points",
    icon: <LoyaltyIcon />,
    tab: "loyalty",
    flag: "loyalty_point_status",
    subs: [
      { label: "Points ledger", tab: "loyalty" },
      { label: "Transfer points", path: "/profile?page=loyalty-points" },
    ],
  },
  {
    id: "coupons",
    title: "Coupons",
    icon: <ConfirmationNumberIcon />,
    tab: "coupons",
    subs: [{ label: "Coupons ledger", tab: "coupons" }],
  },
  {
    id: "wishlist",
    title: "Wishlist",
    icon: <FavoriteBorderIcon />,
    path: "/wishlist",
  },
  {
    id: "explore_win",
    title: "Explore & Win",
    icon: <CasinoOutlinedIcon />,
    path: "/explore-win",
  },
  {
    id: "group_buy",
    title: "Group Buy",
    icon: <GroupsOutlinedIcon />,
    path: "/group-buy",
  },
  {
    id: "subscribe_save",
    title: "Subscribe & Save",
    icon: <AutorenewOutlinedIcon />,
    path: "/subscribe-save",
  },
  {
    id: "social",
    title: "Social Feed",
    icon: <PublicOutlinedIcon />,
    path: "/social",
  },
  {
    id: "live",
    title: "Live Shopping",
    icon: <LiveTvOutlinedIcon />,
    path: "/live",
  },
  {
    id: "referral",
    title: "Referral code",
    icon: <SendToMobileIcon />,
    flag: "ref_earning_status",
    path: "/profile?page=referral-code",
  },
  {
    id: "affiliate",
    title: "Affiliate program",
    icon: <UpgradeOutlinedIcon />,
    path: "/profile?page=affiliate-program",
  },
  {
    id: "inbox",
    title: "Inbox",
    icon: <ChatBubbleOutlineIcon />,
    path: "/profile?page=inbox",
  },
  {
    id: "profile-settings",
    title: "Profile settings",
    icon: <AccountCircleIcon />,
    path: "/profile?page=profile-settings",
  },
  {
    id: "settings",
    title: "Settings",
    icon: <SettingsIcon />,
    path: "/profile?page=settings",
  },
  {
    id: "track-order",
    title: "Track order",
    icon: <LocalShippingOutlinedIcon />,
    path: "/track-order",
  },
  {
    id: "transactions",
    title: "Money transactions",
    icon: <AttachMoneyIcon />,
    path: "/profile?page=aleefmart-transaction",
  },
];

const featureEnabled = (feature, configData) =>
  !feature.flag || Number(configData?.[feature.flag]) !== 0;

const AccountPage = ({ configData }) => {
  const { t } = useTranslation();
  const router = useRouter();
  const [tab, setTab] = useState("orders");
  const ledgerRef = useRef(null);
  const panelRef = useRef(null);
  const [section, setSection] = useState("overview");
  const querySection = router.query.section;

  useEffect(() => {
    if (!router.isReady) return;
    setSection(typeof querySection === "string" && SECTION_META[querySection] ? querySection : "overview");
  }, [router.isReady, querySection]);

  const openSection = (next) => {
    const key = SECTION_META[next] ? next : "overview";
    setSection(key);
    runHook(HOOK_EVENTS.accountSectionChange, { section: key });
    router.replace(
      { pathname: router.pathname, query: { ...router.query, section: key } },
      undefined,
      { shallow: true, scroll: false }
    );
    panelRef.current?.scrollIntoView({ behavior: "smooth", block: "start" });
  };

  const { data: user, isLoading: userLoading, refetch: refetchUser } = useGetUserInfo();
  const wallet = useGetWalletTransactionsList({ offset: 1, type: "all" });
  const loyalty = useGetLoyaltyPointTransactionsList({ offset: 1 });
  const orders = useGetMyOrdersList({ orderType: "list", offset: 1 });
  const coupons = useGetCoupons();

  // Account APIs are module scoped: refetch once the module is known, since a
  // deep link can mount this page before localStorage has one.
  const selectedModuleId = useSelector(
    (state) => state.utilsData?.selectedModule?.id
  );
  useEffect(() => {
    refetchUser();
    wallet.refetch();
    loyalty.refetch();
    orders.refetch();
    coupons.refetch();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [selectedModuleId]);

  const couponRows = rowsFromResponse(coupons.data, "data", normalizeCoupon);
  const ledgers = {
    wallet: {
      rows: rowsFromResponse(wallet.data, "data", normalizeTransaction),
      total: wallet.data?.total_size,
      isLoading: wallet.isLoading,
      isError: wallet.isError,
      retry: () => wallet.refetch(),
    },
    loyalty: {
      rows: rowsFromResponse(loyalty.data, "data", normalizeTransaction),
      total: loyalty.data?.total_size,
      isLoading: loyalty.isLoading,
      isError: loyalty.isError,
      retry: () => loyalty.refetch(),
    },
    orders: {
      rows: rowsFromResponse(orders.data, "orders", normalizeOrder),
      total: orders.data?.total_size,
      isLoading: orders.isLoading,
      isError: orders.isError,
      retry: () => orders.refetch(),
    },
    coupons: {
      rows: couponRows,
      total: couponRows.length,
      isLoading: coupons.isLoading,
      isError: coupons.isError,
      retry: () => coupons.refetch(),
    },
  };

  const selectTab = (nextTab) => {
    const request = runHook(HOOK_EVENTS.accountBeforeTabChange, {
      tab,
      nextTab,
    });
    if (request.cancel) return;
    if (request.path) {
      router.push(request.path);
      return;
    }
    setTab(request.nextTab || nextTab);
  };

  const openLedger = (nextTab) => {
    selectTab(nextTab);
    ledgerRef.current?.scrollIntoView({ behavior: "smooth", block: "start" });
  };

  const runFeature = (feature) => {
    if (feature.tab) openLedger(feature.tab);
    else if (feature.path) router.push(feature.path);
  };

  const name = `${user?.f_name || ""} ${user?.l_name || ""}`.trim() || t("Customer");

  const stats = [
    {
      id: "wallet",
      title: t("Wallet balance"),
      value: getAmountWithSign(user?.wallet_balance ?? 0),
      tab: "wallet",
    },
    {
      id: "loyalty",
      title: t("Loyalty points"),
      value: user?.loyalty_point ?? 0,
      tab: "loyalty",
    },
    { id: "orders", title: t("Total orders"), value: user?.order_count ?? orders.data?.total_size ?? 0, tab: "orders" },
    { id: "coupons", title: t("Coupons"), value: ledgers.coupons.rows.length, tab: "coupons" },
  ];

  return (
    <div className="aleef">
      <div className="as-wrap as-account">
        <section className="as-account-hero">
          <div className="as-account-avatar" aria-hidden="true">
            {user?.image_full_url ? (
              <img src={user.image_full_url} alt="" />
            ) : (
              <span>{name.slice(0, 1).toUpperCase()}</span>
            )}
          </div>
          <div className="as-account-id">
            {userLoading && !user ? (
              <span className="as-skel as-skel-line" />
            ) : (
              <>
                <h1>{name}</h1>
                <p>
                  {[user?.phone, user?.email].filter(Boolean).join(" · ")}
                </p>
                <div className="as-account-chips">
                  {user?.is_email_verified === 1 ? (
                    <span className="as-badge">{t("Email verified")}</span>
                  ) : null}
                  {user?.is_phone_verified === 1 ? (
                    <span className="as-badge">{t("Phone verified")}</span>
                  ) : null}
                  {Number(user?.member_since_days) > 0 ? (
                    <span className="as-chip">
                      {t("Member since")} {user.member_since_days} {t("days")}
                    </span>
                  ) : null}
                </div>
              </>
            )}
          </div>
        </section>

        <section className="as-stat-grid" aria-label={t("Account summary")}>
          {stats.map((stat) => (
            <button
              key={stat.id}
              type="button"
              className="as-stat"
              onClick={() => openLedger(stat.tab)}
            >
              <span>{stat.title}</span>
              <b>{stat.value}</b>
            </button>
          ))}
        </section>

        <div className="as-account-layout">
          <nav className="as-account-nav" aria-label={t("Account sections")}>
            {SECTION_ORDER.map((key) => (
              <button
                key={key}
                type="button"
                className={`as-nav-btn${section === key ? " is-active" : ""}`}
                aria-current={section === key ? "page" : undefined}
                onClick={() => openSection(key)}
              >
                {t(SECTION_META[key].title)}
              </button>
            ))}
          </nav>
          <div className="as-account-main">
            <div ref={panelRef}>
              <AccountSectionPanel
                sectionKey={section}
                onOpenSection={openSection}
                onOpenLedger={openLedger}
              />
            </div>

        <section className="as-section" aria-labelledby="as-features-title">
          <div className="as-head">
            <div className="as-head-copy">
              <h2 id="as-features-title" className="as-h2">{t("Account features")}</h2>
              <p className="as-sub">{t("Every account feature in one place, with its own shortcuts.")}</p>
            </div>
          </div>
          <div className="as-feature-grid">
            {FEATURES.filter((feature) => featureEnabled(feature, configData)).map(
              (feature) => (
                <div key={feature.id} className="as-feature">
                  <button
                    type="button"
                    className="as-feature-main"
                    onClick={() => runFeature(feature)}
                  >
                    <span className="as-feature-ico" aria-hidden="true">
                      {feature.icon}
                    </span>
                    <span>{t(feature.title)}</span>
                  </button>
                  {feature.subs?.length ? (
                    <div className="as-feature-subs">
                      {feature.subs.map((sub) => (
                        <button
                          key={sub.label}
                          type="button"
                          className="as-sub-btn"
                          onClick={() =>
                            sub.tab ? openLedger(sub.tab) : router.push(sub.path)
                          }
                        >
                          {t(sub.label)}
                        </button>
                      ))}
                    </div>
                  ) : null}
                </div>
              )
            )}
          </div>
        </section>

        <section className="as-section" ref={ledgerRef} aria-labelledby="as-ledger-title">
          <div className="as-head">
            <div className="as-head-copy">
              <h2 id="as-ledger-title" className="as-h2">{t("Ledgers")}</h2>
              <p className="as-sub">{t("Orders, wallet, loyalty points and coupons in one ledger view.")}</p>
            </div>
          </div>
          <div className="as-tabs" role="tablist" aria-label={t("Ledger tabs")}>
            {TABS.map((item) => (
              <button
                key={item}
                type="button"
                role="tab"
                id={`as-ledger-tab-${item}`}
                aria-selected={tab === item}
                aria-controls={`as-ledger-panel-${item}`}
                className={`as-tab${tab === item ? " is-active" : ""}`}
                onClick={() => selectTab(item)}
              >
                {t(item === "loyalty" ? "Loyalty points" : item)}
              </button>
            ))}
          </div>
          <AccountLedger
            key={tab}
            tab={tab}
            rows={ledgers[tab].rows}
            isLoading={ledgers[tab].isLoading}
            isError={ledgers[tab].isError}
            onRetry={ledgers[tab].retry}
            totalSize={ledgers[tab].total}
          />
        </section>
          </div>
        </div>
      </div>
    </div>
  );
};

export default AccountPage;
