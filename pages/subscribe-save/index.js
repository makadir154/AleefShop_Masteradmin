import React from "react";
import CssBaseline from "@mui/material/CssBaseline";
import MainLayout from "../../src/components/layout/MainLayout";
import SubscribeSavePage from "../../src/aleefshop/subscribe/SubscribeSavePage";
import { getServerSideProps } from "aleefshop/serverProps";
import SEO from "../../src/components/seo";

const SubscribeSave = ({ configData, landingPageData }) => {
  return (
    <>
      <CssBaseline />
      <SEO
        title={configData ? "Subscribe & Save" : "Loading..."}
        businessName={configData?.business_name}
      />
      <MainLayout configData={configData} landingPageData={landingPageData}>
        <SubscribeSavePage />
      </MainLayout>
    </>
  );
};

export default SubscribeSave;
export { getServerSideProps };
