import { useRouter } from "next/router";
import { useTranslation } from "react-i18next";
import { useSelector } from "react-redux";
import toast from "react-hot-toast";
import { getToken } from "helper-functions/getToken";

const Icon = ({ d }) => (
  <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">
    <path fill="currentColor" d={d} />
  </svg>
);

const ICONS = {
  home: "M12 3 3 10v11h6v-7h6v7h6V10L12 3Z",
  cart: "M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM6.2 6l1.5 7.5A2 2 0 0 0 9.7 15h8.6a2 2 0 0 0 2-1.6L21.6 6H6.2ZM3 3h2.3l.6 1.5H22l-1.6 9.9a4 4 0 0 1-4 3.6H9.7a4 4 0 0 1-3.9-3.2L3.6 5H3V3Z",
  support: "M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1 15h-2v-2h2v2Zm2.1-6.7-.9.9A2.6 2.6 0 0 0 13 13.5h-2v-.5a3 3 0 0 1 .9-2.1l1.2-1.2a1.5 1.5 0 0 0-2.6-1 1.6 1.6 0 0 0-.5 1.1H8a3.5 3.5 0 1 1 7 0 2 2 0 0 1 .1 1.5Z",
  account: "M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5Z",
};

const AleefBottomNav = () => {
  const { t } = useTranslation();
  const router = useRouter();
  const { selectedModule } = useSelector((state) => state.utilsData);
  const path = router.pathname || "";

  const items = [
    { key: "home", label: "Home", href: "/home" },
    ...(selectedModule?.module_type === "parcel"
      ? []
      : [{ key: "cart", label: "Cart" }]),
    { key: "support", label: "Support", href: "/help-and-support" },
    { key: "account", label: "My account", href: "/account" },
  ];

  const go = (item) => {
    if (item.key === "cart") {
      window.dispatchEvent(new CustomEvent("aleefshop:open-cart"));
      return;
    }
    if (item.key === "account" && !getToken()) {
      toast.error(t("Please login"));
      return;
    }
    router.push(item.href);
  };

  return (
    <nav className="as-bottomnav" aria-label={t("Main navigation")}>
      {items.map((item) => {
        const active =
          item.href &&
          (path === item.href ||
            (item.href !== "/home" && path.startsWith(item.href)));
        return (
          <button
            key={item.key}
            type="button"
            className={`as-bottomnav-item${active ? " is-active" : ""}`}
            onClick={() => go(item)}
            aria-current={active ? "page" : undefined}
          >
            <Icon d={ICONS[item.key]} />
            <span>{t(item.label)}</span>
          </button>
        );
      })}
    </nav>
  );
};

export default AleefBottomNav;
