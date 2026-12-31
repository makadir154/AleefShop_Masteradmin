import React from "react";
import CssBaseline from "@mui/material/CssBaseline";
import MainLayout from "../../src/components/layout/MainLayout";
import SocialPage from "../../src/aleefshop/social/SocialPage";
import { getServerSideProps } from "aleefshop/serverProps";
import SEO from "../../src/components/seo";

const Social = ({ configData, landingPageData }) => {
  return (
    <>
      <CssBaseline />
      <SEO title={configData ? "Social" : "Loading..."} businessName={configData?.business_name} />
      <MainLayout configData={configData} landingPageData={landingPageData}>
        <SocialPage initialTab="discover" />
      </MainLayout>
    </>
  );
};

export default Social;
export { getServerSideProps };
