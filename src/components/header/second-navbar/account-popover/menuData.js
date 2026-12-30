import ShoppingCartCheckoutIcon from "@mui/icons-material/ShoppingCartCheckout";
import AccountCircleIcon from "@mui/icons-material/AccountCircle";
import ConfirmationNumberIcon from "@mui/icons-material/ConfirmationNumber";
import WalletIcon from "@mui/icons-material/Wallet";
import LoyaltyIcon from "@mui/icons-material/Loyalty";
import SendToMobileIcon from "@mui/icons-material/SendToMobile";
import ChatBubbleOutlineIcon from "@mui/icons-material/ChatBubbleOutline";
import SettingsIcon from "@mui/icons-material/Settings";
import LocalShippingOutlinedIcon from "@mui/icons-material/LocalShippingOutlined";
import UpgradeOutlinedIcon from "@mui/icons-material/UpgradeOutlined";
import AttachMoneyIcon from "@mui/icons-material/AttachMoney";

// One canonical customer-account navigation registry.
// "page" is the ProfileBody key; "routeOnly" entries navigate outside /profile.
export const menuData = [
  { id: 0, name: "my-account", routeOnly: true, icon: <AccountCircleIcon />, path: "/account" },
  { id: 1, name: "profile-settings", page: "profile-settings", icon: <AccountCircleIcon />, path: "/profile?page=profile-settings" },
  { id: 2, name: "my-orders", page: "my-orders", icon: <ShoppingCartCheckoutIcon />, path: "/profile?page=my-orders" },
  { id: 3, name: "wallet", page: "wallet", featureFlag: "customer_wallet_status", icon: <WalletIcon />, path: "/profile?page=wallet" },
  { id: 4, name: "coupons", page: "coupons", icon: <ConfirmationNumberIcon />, path: "/profile?page=coupons" },
  { id: 5, name: "loyalty-points", page: "loyalty-points", featureFlag: "loyalty_point_status", icon: <LoyaltyIcon />, path: "/profile?page=loyalty-points" },
  { id: 6, name: "referral-code", page: "referral-code", featureFlag: "ref_earning_status", icon: <SendToMobileIcon />, path: "/profile?page=referral-code" },
  { id: 7, name: "inbox", page: "inbox", icon: <ChatBubbleOutlineIcon />, path: "/profile?page=inbox" },
  { id: 8, name: "settings", page: "settings", icon: <SettingsIcon />, path: "/profile?page=settings" },
  { id: 9, name: "affiliate-program", page: "affiliate-program", icon: <UpgradeOutlinedIcon />, path: "/profile?page=affiliate-program" },
  { id: 10, name: "aleefmart-transactions", page: "aleefmart-transaction", icon: <AttachMoneyIcon />, path: "/profile?page=aleefmart-transaction" },
  { id: 11, name: "track-order", routeOnly: true, icon: <LocalShippingOutlinedIcon />, path: "/track-order" },
];
