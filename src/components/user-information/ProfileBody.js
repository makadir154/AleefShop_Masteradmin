import React from "react";
import { Stack } from "@mui/system";
import Wallet from "../wallet";
import Profile from "../profile";

import MyOrders from "../my-orders";
import OrderDetails from "../my-orders/order-details";
import LoyaltyPoints from "../loyalty-points";
import ReferralCode from "../referral-code";
import Coupons from "../coupons";
import Chatting from "../chat/Chatting";
import Settings from "../settings";
import AffiliateProgram from "components/affiliate-program";
import { config } from "react-transition-group";
import ProTransactionIndex from "components/affiliate-program/ProTransactionIndex";

const ProfileBody = ({
  page,
  configData,
  orderId,
  setEditProfile,
  editProfile,
  addAddress,
  setAddAddress,
  editAddress,
  refetch,
  setEditAddress,
  customerFeatures,
}) => {
  const activeComponent = () => {
    const featureForPage = {
      "profile-settings": "account.profile",
      "my-orders": "customer.orders",
      wallet: "customer.wallet",
      "loyalty-points": "customer.points",
      "referral-code": "customer.referrals",
      coupons: "customer.coupons",
      inbox: "customer.messages",
      settings: "customer.settings",
      "affiliate-program": "customer.affiliate",
      "aleefmart-transaction": "customer.transactions",
    };
    const requiredFeature = featureForPage[page];
    if (requiredFeature && customerFeatures?.[requiredFeature]?.enabled === false) {
      return <Profile configData={configData} />;
    }
    if (page === "profile-settings") {
      return (
        <Profile
          configData={configData}
          editProfile={editProfile}
          setEditProfile={setEditProfile}
          addAddress={addAddress}
          setAddAddress={setAddAddress}
          editAddress={editAddress}
          addressRefetch={refetch}
          setEditAddress={setEditAddress}
        />
      );
    }
    if (page === "my-orders" && !orderId) {
      return <MyOrders configData={configData} />;
    }
    if (
      (page === "my-orders?flag=success" ||
        page === "my-orders" ||
        page === "my-orders?flag=cancel") &&
      orderId
    ) {
      return <OrderDetails configData={configData} id={orderId} />;
    }
    if (
      page === "wallet" ||
      page === "wallet?flag=success" ||
      page === "wallet?flag=cancel" ||
      page === "wallet?flag=fail"
    ) {
      return <Wallet configData={configData} />;
    }
    if (page === "loyalty-points") {
      return <LoyaltyPoints configData={configData} />;
    }
    if (page === "referral-code") {
      return <ReferralCode configData={configData} />;
    }
    if (page === "coupons") {
      return <Coupons configData={configData} />;
    }
    if (page === "inbox") {
      return <Chatting configData={configData} />;
    }

    if (page === "settings") {
      return <Settings configData={configData} />;
    }
      if (page === "affiliate-program") {

          return <AffiliateProgram configData={configData} />
      }
      if (page === "aleefmart-transaction" || page === "aleefmart-transactions") {

          return <ProTransactionIndex configData={configData} />
      }
  };
  return <Stack>{activeComponent()}</Stack>;
};

export default ProfileBody;
