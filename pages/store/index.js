import React from "react";
import CssBaseline from "@mui/material/CssBaseline";
import MainLayout from "../../src/components/layout/MainLayout";
import StoreListPage from "../../src/aleefshop/store/StoreListPage";
import { getServerSideProps } from "aleefshop/serverProps";
import SEO from "../../src/components/seo";

const AllStore = ({ configData, landingPageData }) => {
  return (
    <>
      <CssBaseline />
      <SEO
        title={configData ? "Stores" : "Loading..."}
        businessName={configData?.business_name}
      />
      <MainLayout configData={configData} landingPageData={landingPageData}>
        <StoreListPage />
      </MainLayout>
    </>
  );
};

export default AllStore;
export { getServerSideProps };
