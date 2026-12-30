import Link from "next/link";
import { useTranslation } from "react-i18next";
import { useSelector } from "react-redux";

const groups = [
  {
    key: "shop",
    title: "Shop",
    links: [
      { label: "Home", href: "/home" },
      { label: "Stores", href: "/store" },
      { label: "Offers", href: "/flash-sales" },
      { label: "Track order", href: "/track-order" },
    ],
  },
  {
    key: "account",
    title: "My account",
    links: [
      { label: "Account overview", href: "/account" },
      { label: "My orders", href: "/profile?page=my-orders" },
      { label: "Wallet", href: "/profile?page=wallet" },
      { label: "Loyalty points", href: "/profile?page=loyalty-points" },
      { label: "Referral code", href: "/profile?page=referral-code" },
    ],
  },
  {
    key: "support",
    title: "Support",
    links: [
      { label: "Help and support", href: "/help-and-support" },
      { label: "About us", href: "/about-us" },
      { label: "Privacy policy", href: "/privacy-policy" },
      { label: "Terms and conditions", href: "/terms-and-conditions" },
      { label: "Refund policy", href: "/refund-policy" },
    ],
  },
];

const AleefFooter = () => {
  const { t } = useTranslation();
  const { configData } = useSelector((state) => state.configData);
  const businessName = configData?.business_name || "AleefShop";
  const year = new Date().getFullYear();

  return (
    <footer className="as-footer">
      <div className="as-footer-inner">
        <div className="as-footer-brand">
          <strong>{businessName}</strong>
          <p>
            {t(
              "One marketplace for groceries, food, pharmacy, parcels and more, delivered from trusted sellers near you."
            )}
          </p>
          <div className="as-footer-partner">
            <Link href="/store-registration">{t("Sell on")} {businessName}</Link>
            <Link href="/deliveryman-registration">
              {t("Deliver with us")}
            </Link>
          </div>
        </div>

        {groups.map((group) => (
          <nav
            key={group.key}
            className="as-footer-col"
            aria-label={t(group.title)}
          >
            <h3>{t(group.title)}</h3>
            <ul>
              {group.links.map((link) => (
                <li key={link.href}>
                  <Link href={link.href}>{t(link.label)}</Link>
                </li>
              ))}
            </ul>
          </nav>
        ))}

        <div className="as-footer-col as-footer-contact">
          <h3>{t("Contact")}</h3>
          <ul>
            {configData?.phone && (
              <li>
                <a href={`tel:${configData.phone}`}>{configData.phone}</a>
              </li>
            )}
            {configData?.email && (
              <li>
                <a href={`mailto:${configData.email}`}>{configData.email}</a>
              </li>
            )}
            {configData?.address && <li>{configData.address}</li>}
          </ul>
        </div>
      </div>
      <div className="as-footer-bottom">
        <span>
          &copy; {year} {businessName}. {t("All rights reserved.")}
        </span>
      </div>
    </footer>
  );
};

export default AleefFooter;
