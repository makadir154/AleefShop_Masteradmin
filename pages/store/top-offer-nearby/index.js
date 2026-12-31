import React from "react";
import CssBaseline from "@mui/material/CssBaseline";
import { useTranslation } from "react-i18next";
import MainLayout from "../../../src/components/layout/MainLayout";
import StoreListPage from "../../../src/aleefshop/store/StoreListPage";
import { getServerSideProps } from "..";
import SEO from "../../../src/components/seo";

const StoreListByPreset = ({ configData, landingPageData }) => {
  const { t } = useTranslation();
  return (
    <>
      <CssBaseline />
      <SEO
        title={configData ? t("Top offers near you") : "Loading..."}
        businessName={configData?.business_name}
      />
      <MainLayout configData={configData} landingPageData={landingPageData}>
        <StoreListPage preset="top_offer_near_me" />
      </MainLayout>
    </>
  );
};

export default StoreListByPreset;
export { getServerSideProps };
