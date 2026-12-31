import React from "react";
import CssBaseline from "@mui/material/CssBaseline";
import MainLayout from "../../src/components/layout/MainLayout";
import ExploreWinPage from "../../src/aleefshop/games/ExploreWinPage";
import { getServerSideProps } from "aleefshop/serverProps";
import SEO from "../../src/components/seo";

const ExploreWin = ({ configData, landingPageData }) => {
  return (
    <>
      <CssBaseline />
      <SEO
        title={configData ? "Explore & Win" : "Loading..."}
        businessName={configData?.business_name}
      />
      <MainLayout configData={configData} landingPageData={landingPageData}>
        <ExploreWinPage />
      </MainLayout>
    </>
  );
};

export default ExploreWin;
export { getServerSideProps };
