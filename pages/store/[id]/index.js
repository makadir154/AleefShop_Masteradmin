import React, { useEffect } from "react";
import CssBaseline from "@mui/material/CssBaseline";
import { useDispatch } from "react-redux";
import Router, { useRouter } from "next/router";
import { setConfigData } from "redux/slices/configData";
import MainLayout from "../../../src/components/layout/MainLayout";
import SEO from "../../../src/components/seo";
import { NoSsr } from "@mui/material";
import { config_api, store_details_api } from "api-manage/ApiRoutes";
import StorePage from "../../../src/aleefshop/store/StorePage";

const StoreDetail = ({ configData, storeDetails, landingPageData, moduleId }) => {
  const dispatch = useDispatch();
  const router = useRouter();
  const { distance } = router.query;
  const storeName = storeDetails?.name || "";
  const title = storeName || "Store";

  // Legacy "Visit Again" rows read this key; keep writing it for the new store page.
  useEffect(() => {
    if (!storeDetails?.id) return;
    try {
      const visited = JSON.parse(localStorage.getItem("visitedStores") || "[]");
      if (!visited.some((item) => item?.id === storeDetails.id)) {
        visited.push({ ...storeDetails, distance });
        localStorage.setItem("visitedStores", JSON.stringify(visited));
      }
    } catch (e) {
      // malformed storage: skip tracking
    }
  }, [storeDetails, distance]);

  useEffect(() => {
    if (configData) {
      if (configData?.maintenance_mode) {
        Router.push("/maintainance");
      } else {
        dispatch(setConfigData(configData));
      }
    }
  }, [configData, dispatch]);

  return (
    <>
      <CssBaseline />
      <SEO
        title={title}
        image={storeDetails?.meta_image_full_url || storeDetails?.cover_photo_full_url}
        businessName={configData?.business_name}
        description={storeDetails?.meta_description}
        configData={configData}
      />
      <MainLayout configData={configData} landingPageData={landingPageData}>
        <NoSsr>
          <StorePage storeDetails={storeDetails} moduleId={moduleId} />
        </NoSsr>
      </MainLayout>
    </>
  );
};

export default StoreDetail;
export const getServerSideProps = async (context) => {
  const storeId = context.query.id;
  const moduleId = context.query.module_id;
  const { req } = context;
  const language = req.cookies.languageSetting;
  const lat = context.query.lat;
  const lng = context.query.lng;
  const base = process.env.NEXT_PUBLIC_BASE_URL;

  const [configRes, storeDetailsRes, landingPageRes] = await Promise.all([
    fetch(`${base}${config_api}`, {
      method: "GET",
      headers: {
        "X-software-id": 33571750,
        "X-server": "server",
        origin: process.env.NEXT_CLIENT_HOST_URL,
        "X-localization": language,
        lat: lat,
        lng: lng,
      },
    }).catch(() => null),
    fetch(`${base}${store_details_api}/${storeId}`, {
      method: "GET",
      headers: {
        moduleId: moduleId,
        "X-software-id": 33571750,
        "X-server": "server",
        origin: process.env.NEXT_CLIENT_HOST_URL,
        "X-localization": language,
      },
    }).catch(() => null),
    fetch(`${base}/api/v1/react-landing-page`, {
      method: "GET",
      headers: {
        "X-software-id": 33571750,
        "X-server": "server",
        origin: process.env.NEXT_CLIENT_HOST_URL,
        "X-localization": language,
      },
    }).catch(() => null),
  ]);

  const safeJson = async (response) => {
    if (!response || !response.ok) return null;
    try {
      return await response.json();
    } catch (error) {
      return null;
    }
  };

  const configData = await safeJson(configRes);
  const storeDetails = await safeJson(storeDetailsRes);
  const landingPageData = await safeJson(landingPageRes);

  return {
    props: {
      configData,
      storeDetails,
      landingPageData,
      moduleId: moduleId ? String(moduleId) : null,
    },
  };
};
