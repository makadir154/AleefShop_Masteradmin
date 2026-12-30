import React, { useState } from "react";
import { Box } from "@mui/system";
import {
  Divider,
  ListItemIcon,
  MenuItem,
  MenuList,
  Typography,
} from "@mui/material";

import ListItemText from "@mui/material/ListItemText";
import { useTranslation } from "react-i18next";
import LogoutIcon from "@mui/icons-material/Logout";
import CustomDialogConfirm from "../../../custom-dialog/confirm/CustomDialogConfirm";
import { useDispatch, useSelector } from "react-redux";
import toast from "react-hot-toast";
import { logoutSuccessFull } from "utils/toasterMessages";
import { menuData } from "./menuData";
import { useRouter } from "next/router";
import { clearCustomerSession } from "utils/clearCustomerSession";
import AleefFeatureButton from "components/common/aleef-feature-button";

const Menu = ({ onClose, cartListRefetch }) => {
  const { t } = useTranslation();
  const [openModal, setOpenModal] = useState(false);
  const [isLogoutLoading, setIsLogoutLoading] = useState(false);
  const { configData } = useSelector((state) => state.configData);
  const dispatch = useDispatch();
  const router = useRouter();
  const handleLogout = async () => {
    setIsLogoutLoading(true);
    try {
      clearCustomerSession(dispatch);
      onClose?.();
      setOpenModal(false);
      toast.success(t(logoutSuccessFull));
      await router.push("/home");
    } catch (err) {
      toast.error(t("Unable to logout."));
    } finally {
      setIsLogoutLoading(false);
    }
  };
  const descriptions = {
    "my-account": "Dashboard, features and all ledgers",
    "profile-settings": "Your profile and verification",
    "my-orders": "Orders, delivery and after-sales",
    wallet: "Your monetary wallet activity",
    coupons: "Available offers and savings",
    "loyalty-points": "Points and reward activity",
    "referral-code": "Invite friends and track referrals",
    inbox: "Messages and support conversations",
    settings: "Preferences and account controls",
    "affiliate-program": "Affiliate links and performance",
    "aleefmart-transactions": "Your Pro transaction records",
    "track-order": "Follow an order delivery",
  };
  const isActive = (item) =>
    item?.routeOnly
      ? router.pathname === item.path
      : router.query?.page === (item?.page || item?.name) ||
        (!router.query?.page && item?.page === "profile-settings");

  const handleClick = (item) => {
    if (item?.routeOnly && item?.path) {
      router.push(item.path);
    } else {
      router.push({ pathname: "/profile", query: { page: item?.page || item?.name } });
    }
    onClose?.();
  };
  return (
    <Box>
      <MenuList sx={{ display: "grid", gap: 0.75, p: 1.25 }}>
        {menuData.map((item) => {
          if (item?.featureFlag && Number(configData?.[item.featureFlag]) === 0) {
            return null;
          }
          return (
            <AleefFeatureButton
              key={item.id}
              icon={item.icon}
              title={t(item?.name?.replace(/-/g, " "))}
              description={descriptions[item?.name]}
              active={isActive(item)}
              compact
              onClick={() => handleClick(item)}
            />
          );
        })}
        <Divider sx={{ my: 0.75 }} />
        <MenuItem
          onClick={() => {
            setOpenModal(true);
            setIsLogoutLoading(false);
          }}
          sx={{
            "&:hover": {
              backgroundColor: (theme) => theme.palette.primary.semiLight,
            },
          }}
        >
          <ListItemIcon sx={{ minWidth: "25px !important" }}>
            <LogoutIcon fontSize="small" />
          </ListItemIcon>
          <ListItemText
            primary={
              <Typography
                variant="body1"
                sx={{
                  "&:hover": {
                    color: (theme) =>
                      theme.palette.mode === "dark"
                        ? theme.palette.neutral[100]
                        : theme.palette.neutral[1000],
                  },
                }}
              >
                {t("Logout")}
              </Typography>
            }
          />
        </MenuItem>
      </MenuList>
      <CustomDialogConfirm
        isLoading={isLogoutLoading}
        dialogTexts={t("Are you sure you want to  logout?")}
        open={openModal}
        onClose={() => setOpenModal(false)}
        onSuccess={handleLogout}
      />
    </Box>
  );
};
export default Menu;
