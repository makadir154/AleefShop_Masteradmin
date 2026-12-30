import { useEffect } from "react";
import { NoSsr } from "@mui/material";
import { useDispatch, useSelector } from "react-redux";
import { useRouter } from "next/router";
import MainLayout from "../../src/components/layout/MainLayout";
import AuthGuard from "../../src/components/route-guard/AuthGuard";
import SEO from "../../src/components/seo";
import AccountPage from "../../src/aleefshop/account/AccountPage";
import { useGetConfigData } from "../../src/api-manage/hooks/useGetConfigData";
import { setConfigData } from "../../src/redux/slices/configData";

const Account = () => {
  const dispatch = useDispatch();
  const router = useRouter();
  const { landingPageData, configData } = useSelector((state) => state.configData);
  const { data: dataConfig, refetch: configRefetch } = useGetConfigData();

  useEffect(() => {
    if (!configData) configRefetch();
  }, [configData, configRefetch]);

  useEffect(() => {
    if (dataConfig) dispatch(setConfigData(dataConfig));
  }, [dataConfig, dispatch]);

  return (
    <>
      <SEO
        title={configData?.business_name ? "My Account" : undefined}
        image={configData?.fav_icon_full_url}
        businessName={configData?.business_name}
        configData={configData}
      />
      <MainLayout configData={configData} landingPageData={landingPageData}>
        <NoSsr>
          <AuthGuard from={router.pathname.replace("/", "")}>
            <AccountPage configData={configData} />
          </AuthGuard>
        </NoSsr>
      </MainLayout>
    </>
  );
};

export default Account;
