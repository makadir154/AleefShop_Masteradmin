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

const Account = ({ serverConfigData }) => {
  const dispatch = useDispatch();
  const router = useRouter();
  const { landingPageData, configData } = useSelector((state) => state.configData);
  const { data: dataConfig, refetch: configRefetch } = useGetConfigData();
  // The server copy gives the page its real title and brand before the
  // client config request finishes.
  const pageConfig = configData || serverConfigData;

  useEffect(() => {
    if (!configData) configRefetch();
  }, [configData, configRefetch]);

  useEffect(() => {
    if (dataConfig) dispatch(setConfigData(dataConfig));
  }, [dataConfig, dispatch]);

  return (
    <>
      <SEO
        title="My Account"
        image={pageConfig?.fav_icon_full_url}
        businessName={pageConfig?.business_name}
        configData={pageConfig}
      />
      <MainLayout configData={pageConfig} landingPageData={landingPageData}>
        <NoSsr>
          <AuthGuard from={router.pathname.replace("/", "")}>
            <AccountPage configData={pageConfig} />
          </AuthGuard>
        </NoSsr>
      </MainLayout>
    </>
  );
};

export default Account;

// Private page: fetch the brand config per request (never shared-cached) so the
// title and shell render correctly on the server.
export const getServerSideProps = async ({ req, res }) => {
  res.setHeader("Cache-Control", "private, no-store");
  try {
    const configRes = await fetch(
      `${process.env.NEXT_PUBLIC_BASE_URL}/api/v1/config`,
      {
        method: "GET",
        headers: {
          "X-software-id": 33571750,
          "X-server": "server",
          origin: process.env.NEXT_CLIENT_HOST_URL,
          "X-localization": req.cookies.languageSetting,
        },
      }
    );
    const serverConfigData = await configRes.json();
    return { props: { serverConfigData: serverConfigData || null } };
  } catch (error) {
    return { props: { serverConfigData: null } };
  }
};
