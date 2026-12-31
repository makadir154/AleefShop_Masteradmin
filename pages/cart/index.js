import React, { useEffect } from "react";
import CssBaseline from "@mui/material/CssBaseline";
import { useDispatch } from "react-redux";
import MainLayout from "../../src/components/layout/MainLayout";
import CartPage from "../../src/aleefshop/cart/CartPage";
import { getServerSideProps } from "aleefshop/serverProps";
import SEO from "../../src/components/seo";
import { setConfigData } from "redux/slices/configData";

const Cart = ({ configData, landingPageData }) => {
  const dispatch = useDispatch();

  // The cart maths read tax/charge flags from redux, as the legacy pages do.
  useEffect(() => {
    if (configData) dispatch(setConfigData(configData));
  }, [configData, dispatch]);

  return (
    <>
      <CssBaseline />
      <SEO
        title={configData ? "Cart" : "Loading..."}
        businessName={configData?.business_name}
      />
      <MainLayout configData={configData} landingPageData={landingPageData}>
        <CartPage />
      </MainLayout>
    </>
  );
};

export default Cart;
export { getServerSideProps };
