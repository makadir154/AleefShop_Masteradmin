import { useRouter } from "next/router";
import PropTypes from "prop-types";
import React, { useEffect } from "react";
import { useDispatch } from "react-redux";
import useGetModule from "../../api-manage/hooks/react-query/useGetModule";
import { setSelectedModule } from "../../redux/slices/utils";
import BackHomeBar from "../../aleefshop/BackHomeBar";
import AleefHeader from "../../aleefshop/shell/AleefHeader";
import AleefFooter from "../../aleefshop/shell/AleefFooter";
import AleefBottomNav from "../../aleefshop/shell/AleefBottomNav";

const MainLayout = ({ children, configData }) => {
  const { data, refetch } = useGetModule();
  const router = useRouter();
  const dispatch = useDispatch();

  useEffect(() => {
    // Deep links (e.g. /account) may arrive without a stored module yet.
    if (router.pathname === "/home" || !localStorage.getItem("module")) refetch();
  }, [router.pathname, refetch]);

  // Keep the stored module in step with the modules this server offers.
  if (data && typeof window !== "undefined") {
    const storedType = JSON.parse(localStorage.getItem("module") || "null")
      ?.module_type;
    if (data.length === 0) {
      localStorage.removeItem("module");
    } else if (!data.find((item) => item.module_type === storedType)) {
      const newModule = data[0];
      localStorage.setItem("module", JSON.stringify(newModule));
      dispatch(setSelectedModule(newModule));
    }
  }

  return (
    <div className="as-shell aleef" data-brand={configData?.business_name}>
      <AleefHeader />
      <main className="as-main">
        <BackHomeBar />
        {children}
      </main>
      <AleefFooter />
      <AleefBottomNav />
    </div>
  );
};

MainLayout.propTypes = {
  children: PropTypes.node,
};

export default React.memo(MainLayout);
