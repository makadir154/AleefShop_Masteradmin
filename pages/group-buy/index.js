import React from "react";
import CssBaseline from "@mui/material/CssBaseline";
import MainLayout from "../../src/components/layout/MainLayout";
import GroupBuyPage from "../../src/aleefshop/groupbuy/GroupBuyPage";
import { getServerSideProps } from "aleefshop/serverProps";
import SEO from "../../src/components/seo";

const GroupBuy = ({ configData, landingPageData }) => {
  return (
    <>
      <CssBaseline />
      <SEO
        title={configData ? "Group Buy" : "Loading..."}
        businessName={configData?.business_name}
      />
      <MainLayout configData={configData} landingPageData={landingPageData}>
        <GroupBuyPage />
      </MainLayout>
    </>
  );
};

export default GroupBuy;
export { getServerSideProps };
