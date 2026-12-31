import React, { useEffect, useState } from "react";
import CssBaseline from "@mui/material/CssBaseline";
import MainLayout from "../../src/components/layout/MainLayout";
import ProductDetails from "../../src/components/product-details/ProductDetails";
import { useSelector } from "react-redux";
import SEO from "../../src/components/seo";
import CustomContainer from "../../src/components/container";
import useScrollToTop from "api-manage/hooks/custom-hooks/useScrollToTop";
import MainApi from "../../src/api-manage/MainApi";
import { useRouter } from "next/router";
import { getEngine } from "../../src/aleefshop/engines";
import { normalizeProductDetails } from "../../src/aleefshop/adapters/productAdapter";
import ProductPage from "../../src/aleefshop/product/ProductPage";

const Index = ({ configData, productDetailsData, landingPageData, productId }) => {
  useScrollToTop();
  const { cartList, campaignItem } = useSelector((state) => state.cart);
  const [productDetails, setProductDetails] = useState([]);
    const { query } = useRouter();
    useEffect(() => {

        MainApi.get(`/api/v1/track/link/${productId}?code=${query.code ?? ''}`);

    }, []);

  // Plain items use the new AleefShop product page; items with variants,
  // add-ons or food options keep the existing option picker flow.
  const engine = getEngine(productDetailsData?.module_type);
  const newProductItem = normalizeProductDetails(productDetailsData, engine);
  const useNewProductPage = Boolean(
    newProductItem && engine.supportsQuickAdd(newProductItem)
  );
  const productModuleId = `${
    query.module_id || productDetailsData?.module_id || ""
  }`;

  useEffect(() => {
    handleProductDetails();
  }, [productDetailsData, cartList]);

  const handleProductDetails = () => {
    if (productDetailsData) {
      if (cartList?.length > 0) {
        const isExist = cartList?.find(
          (item) => item?.id === productDetailsData?.id
        );

        if (isExist) {
          let tempData = {
            ...isExist,
            store_details: productDetailsData?.store_details,
          };
          setProductDetails([tempData]);
        } else {
          setProductDetails([productDetailsData]);
        }
      } else {
        setProductDetails([productDetailsData]);
      }
    } else {
      //productDetailsData only be null if this page is for campaign
      setProductDetails([{ ...campaignItem, isCampaignItem: true }]);
    }
  };
  return (
    <>
      <CssBaseline />
      <SEO
        title={
          configData
            ? `${
                productDetailsData?.name ||
                productDetails[0]?.name ||
                (productType ? "Campaign" : "Product")
              }`
            : "Loading..."
        }
        image={
          newProductItem?.image_full_url ||
          (configData?.base_urls?.item_image_url && productDetailsData?.image
            ? `${configData.base_urls.item_image_url}/${productDetailsData.image}`
            : "")
        }
        businessName={configData?.business_name}
        description={`${productDetailsData?.description}`}
        configData={configData}
      />
      <MainLayout configData={configData} landingPageData={landingPageData}>
        {useNewProductPage ? (
          <div className="as-wrap">
            <ProductPage
              item={newProductItem}
              engine={engine}
              moduleId={productModuleId}
            />
          </div>
        ) : (
          <CustomContainer>
            {productDetails.length > 0 && (
              <ProductDetails
                productDetailsData={productDetails[0]}
                configData={configData}
              />
            )}
          </CustomContainer>
        )}
      </MainLayout>
    </>
  );
};

export default Index;
export const getServerSideProps = async (context) => {
  const { req } = context;
  const language = req.cookies.languageSetting;
  const configRes = await fetch(
    `${process.env.NEXT_PUBLIC_BASE_URL}/api/v1/config`,
    {
      method: "GET",
      headers: {
        "X-software-id": 33571750,
        "X-server": "server",
        origin: process.env.NEXT_CLIENT_HOST_URL,
        "X-localization": language,
      },
    }
  );
  const config = await configRes.json();
  const productId = context.query.id;
  const moduleId = context.query.module_id;
  const productType = context.query?.product_type;
  let productDetailsData = null;
  if (!productType) {
    const fetchDetails = async (modId) => {
      const res = await fetch(
        `${process.env.NEXT_PUBLIC_BASE_URL}/api/v1/items/details/${productId}`,
        {
          method: "GET",
          headers: {
            moduleId: modId,
            "X-localization": language,
          },
        }
      );
      return res.json();
    };
    if (moduleId) {
      productDetailsData = await fetchDetails(moduleId);
    }
    // Bare links (SEO, shared URLs) carry no module_id: probe the known
    // modules until the backend returns the item instead of a 403.
    if (!productDetailsData?.id) {
      for (const modId of ["1", "2", "3", "4", "5", "6", "7", "8"]) {
        if (String(modId) === String(moduleId)) continue;
        const data = await fetchDetails(modId);
        if (data?.id) {
          productDetailsData = data;
          break;
        }
      }
    }
  }
  const landingPageRes = await fetch(
    `${process.env.NEXT_PUBLIC_BASE_URL}/api/v1/react-landing-page`,
    {
      method: "GET",
      headers: {
        "X-software-id": 33571750,
        "X-server": "server",
        origin: process.env.NEXT_CLIENT_HOST_URL,
        "X-localization": language,
      },
    }
  );
  const landingPageData = await landingPageRes.json();

  return {
    props: {
      configData: config,
      productDetailsData: !productType ? productDetailsData : null,
      landingPageData: landingPageData,
          productId: productId
    },
  };
};
