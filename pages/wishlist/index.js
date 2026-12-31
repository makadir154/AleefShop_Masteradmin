import React from "react";
import CssBaseline from "@mui/material/CssBaseline";
import MainLayout from "../../src/components/layout/MainLayout";
import WishlistPage from "../../src/aleefshop/wishlist/WishlistPage";
import { getServerSideProps } from "aleefshop/serverProps";
import SEO from "../../src/components/seo";

const Wishlist = ({ configData, landingPageData }) => {
  return (
    <>
      <CssBaseline />
      <SEO
        title={configData ? "Wishlist" : "Loading..."}
        businessName={configData?.business_name}
      />
      <MainLayout configData={configData} landingPageData={landingPageData}>
        <WishlistPage />
      </MainLayout>
    </>
  );
};

export default Wishlist;
export { getServerSideProps };
